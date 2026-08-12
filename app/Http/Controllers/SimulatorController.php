<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Lead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use App\Models\Product;
use App\Models\KnowledgeBase;
use App\Services\AISalesAgentService;

class SimulatorController extends Controller
{
    protected AISalesAgentService $aiService;

    public function __construct(AISalesAgentService $aiService)
    {
        $this->aiService = $aiService;
    }

    public function index()
    {
        $settings = Setting::first();
        
        // Find or create standard Simulator Demo Lead
        $simulatorLead = Lead::firstOrCreate(
            ['whatsapp_id' => '15550198888'],
            [
                'phone_number' => '+1 (555) 019-8888',
                'name' => 'Alex Rivera (Demo Customer)',
                'company' => 'Apex Growth Solutions',
                'email' => 'alex@apexgrowth.io',
                'status' => 'AI_ENGAGED',
                'temperature' => 'WARM',
                'qualification_score' => 65,
                'deal_value' => 2400.00,
                'ai_enabled' => true,
                'last_message_at' => now(),
            ]
        );

        $conversation = Conversation::firstOrCreate(
            ['lead_id' => $simulatorLead->id],
            [
                'channel' => 'web_simulator',
                'status' => 'active',
                'is_ai_handled' => true,
                'last_message_preview' => 'Simulator session ready',
                'last_message_at' => now(),
            ]
        );

        $messages = Message::where('conversation_id', $conversation->id)
            ->orderBy('created_at', 'asc')
            ->get();

        // If no messages, seed initial welcome message from AI
        if ($messages->isEmpty()) {
            $welcomeMsg = Message::create([
                'conversation_id' => $conversation->id,
                'lead_id' => $simulatorLead->id,
                'sender_type' => 'ai_agent',
                'sender_name' => $settings->ai_persona_name ?? 'Sophia AI',
                'message_type' => 'text',
                'content' => "Hello Alex! 👋 I'm {$settings->ai_persona_name}, Senior Solutions Specialist at {$settings->company_name}.\n\nHow can I assist your sales team today? Feel free to ask about our pricing plans, features, or booking a live demo!",
                'delivery_status' => 'read',
            ]);
            $messages = collect([$welcomeMsg]);
        }

        $products = Product::where('is_active', true)->get();
        $knowledgeItems = KnowledgeBase::where('is_active', true)->get();

        return Inertia::render('Simulator/Index', [
            'lead' => $simulatorLead,
            'conversation' => $conversation,
            'messages' => $messages,
            'products' => $products,
            'knowledgeItems' => $knowledgeItems,
        ]);
    }

    /**
     * Simulate an Inbound WhatsApp Message from customer in Sandbox
     */
    public function simulateInboundMessage(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'lead_id' => 'required|exists:leads,id',
            'conversation_id' => 'required|exists:conversations,id',
        ]);

        $lead = Lead::findOrFail($validated['lead_id']);
        $conversation = Conversation::findOrFail($validated['conversation_id']);

        // 1. Store Customer Inbound Message
        $userMsg = Message::create([
            'conversation_id' => $conversation->id,
            'lead_id' => $lead->id,
            'sender_type' => 'lead',
            'sender_name' => $lead->name ?? 'Customer',
            'message_type' => 'text',
            'content' => $validated['message'],
            'whatsapp_message_id' => 'sim_' . uniqid(),
            'delivery_status' => 'read',
        ]);

        $conversation->update([
            'last_message_preview' => substr($validated['message'], 0, 150),
            'last_sender_type' => 'lead',
            'last_message_at' => now(),
        ]);

        // 2. Run AI Engine
        $aiResult = $this->aiService->processInboundMessage($lead, $conversation, $validated['message']);

        // 3. Fetch latest AI message
        $latestAiMsg = Message::where('conversation_id', $conversation->id)
            ->where('sender_type', 'ai_agent')
            ->latest()
            ->first();

        return response()->json([
            'success' => true,
            'user_message' => $userMsg,
            'ai_message' => $latestAiMsg,
            'ai_result' => $aiResult,
            'lead' => $lead->fresh(),
        ]);
    }

    /**
     * Reset Simulator Sandbox Conversation
     */
    public function resetSession(Request $request)
    {
        $validated = $request->validate([
            'lead_id' => 'required|exists:leads,id',
            'conversation_id' => 'required|exists:conversations,id',
        ]);

        $lead = Lead::findOrFail($validated['lead_id']);
        $conversation = Conversation::findOrFail($validated['conversation_id']);

        // Delete previous messages
        Message::where('conversation_id', $conversation->id)->delete();

        // Reset Lead properties
        $lead->update([
            'status' => 'AI_ENGAGED',
            'temperature' => 'WARM',
            'qualification_score' => 60,
            'estimated_budget' => null,
            'timeline' => null,
            'pain_points' => null,
            'ai_enabled' => true,
        ]);

        $settings = Setting::first();

        // Add fresh welcome message
        $welcome = Message::create([
            'conversation_id' => $conversation->id,
            'lead_id' => $lead->id,
            'sender_type' => 'ai_agent',
            'sender_name' => $settings->ai_persona_name ?? 'Sophia AI',
            'message_type' => 'text',
            'content' => "Hello Alex! 👋 I'm {$settings->ai_persona_name}, Senior Solutions Specialist at {$settings->company_name}.\n\nHow can I assist your sales team today? Feel free to ask about our pricing plans, features, or booking a live demo!",
            'delivery_status' => 'read',
        ]);

        return response()->json([
            'success' => true,
            'lead' => $lead->fresh(),
            'messages' => [$welcome],
        ]);
    }
}
