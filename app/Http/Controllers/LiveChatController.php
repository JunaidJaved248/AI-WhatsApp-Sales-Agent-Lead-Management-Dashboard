<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Services\WhatsAppService;
use App\Services\AISalesAgentService;

class LiveChatController extends Controller
{
    protected WhatsAppService $whatsappService;
    protected AISalesAgentService $aiService;

    public function __construct(WhatsAppService $whatsappService, AISalesAgentService $aiService)
    {
        $this->whatsappService = $whatsappService;
        $this->aiService = $aiService;
    }

    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all'); // all, ai_active, human_waiting, hot
        $activeConversationId = $request->query('conversation_id');

        $query = Conversation::with(['lead.assignedUser'])
            ->orderBy('last_message_at', 'desc');

        if ($filter === 'ai_active') {
            $query->where('is_ai_handled', true);
        } elseif ($filter === 'human_waiting') {
            $query->where('is_ai_handled', false);
        } elseif ($filter === 'hot') {
            $query->whereHas('lead', function ($q) {
                $q->where('temperature', 'HOT');
            });
        }

        $conversations = $query->get();

        // Selected conversation
        $activeConversation = null;
        $activeMessages = [];
        if ($activeConversationId) {
            $activeConversation = Conversation::with(['lead.assignedUser', 'lead.appointments'])->find($activeConversationId);
        } elseif ($conversations->isNotEmpty()) {
            $activeConversation = Conversation::with(['lead.assignedUser', 'lead.appointments'])->find($conversations->first()->id);
        }

        if ($activeConversation) {
            $activeMessages = Message::where('conversation_id', $activeConversation->id)
                ->orderBy('created_at', 'asc')
                ->get();

            // Mark as read
            $activeConversation->update(['unread_count' => 0]);
        }

        $products = Product::where('is_active', true)->get();

        return Inertia::render('LiveChat/Index', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'activeMessages' => $activeMessages,
            'currentFilter' => $filter,
            'products' => $products,
        ]);
    }

    /**
     * Send a manual message from a human sales agent
     */
    public function sendMessage(Request $request)
    {
        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'content' => 'required|string',
        ]);

        $conversation = Conversation::with('lead')->findOrFail($validated['conversation_id']);
        $lead = $conversation->lead;

        // Store outbound message
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'lead_id' => $lead->id,
            'sender_type' => 'human_agent',
            'sender_name' => $request->user()->name ?? 'Sales Agent',
            'message_type' => 'text',
            'content' => $validated['content'],
            'whatsapp_message_id' => 'manual_' . uniqid(),
            'delivery_status' => 'delivered',
        ]);

        // Send via WhatsApp API
        $this->whatsappService->sendTextMessage($lead->phone_number, $validated['content']);

        // Update conversation & lead
        $conversation->update([
            'last_message_preview' => substr($validated['content'], 0, 150),
            'last_sender_type' => 'human_agent',
            'last_message_at' => now(),
        ]);

        $lead->update([
            'last_message_at' => now(),
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id ?? null,
            'activity_type' => 'message_sent',
            'title' => 'Human Agent Replied',
            'description' => substr($validated['content'], 0, 200),
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', 'Message sent to lead!');
    }

    /**
     * Toggle AI Auto-Pilot on/off for a specific lead
     */
    public function toggleAI(Request $request)
    {
        $validated = $request->validate([
            'lead_id' => 'required|exists:leads,id',
            'ai_enabled' => 'required|boolean',
        ]);

        $lead = Lead::findOrFail($validated['lead_id']);
        $lead->update([
            'ai_enabled' => $validated['ai_enabled'],
            'human_takeover_at' => $validated['ai_enabled'] ? null : now(),
            'status' => $validated['ai_enabled'] ? 'AI_ENGAGED' : 'HUMAN_TAKEOVER',
        ]);

        Conversation::where('lead_id', $lead->id)->update([
            'is_ai_handled' => $validated['ai_enabled'],
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id ?? null,
            'activity_type' => $validated['ai_enabled'] ? 'ai_resumed' : 'human_takeover',
            'title' => $validated['ai_enabled'] ? 'AI Auto-Pilot Resumed' : 'Human Agent Took Over Chat',
            'description' => $validated['ai_enabled'] 
                ? 'AI Sales Specialist is now auto-replying to new inbound messages.'
                : 'AI auto-replies paused. Human sales representative is handling conversation.',
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'ai_enabled' => $lead->ai_enabled]);
        }

        return redirect()->back()->with('success', $validated['ai_enabled'] ? 'AI Auto-Pilot enabled' : 'Human takeover activated');
    }

    /**
     * AI Copilot Reply Suggestions
     */
    public function generateCopilotSuggestions(Request $request)
    {
        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
        ]);

        $conversation = Conversation::with('lead')->findOrFail($validated['conversation_id']);
        $suggestions = $this->aiService->generateCopilotSuggestions($conversation);

        return response()->json(['success' => true, 'suggestions' => $suggestions]);
    }

    /**
     * AI Summarize Conversation
     */
    public function summarizeConversation(Request $request)
    {
        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
        ]);

        $conversation = Conversation::with(['lead', 'messages'])->findOrFail($validated['conversation_id']);
        $summary = $this->aiService->summarizeConversation($conversation);

        return response()->json(['success' => true, 'summary' => $summary]);
    }
}
