<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;
use App\Models\Lead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\LeadActivity;
use App\Services\WhatsAppService;
use App\Services\AISalesAgentService;

class WhatsAppWebhookController extends Controller
{
    protected WhatsAppService $whatsappService;
    protected AISalesAgentService $aiService;

    public function __construct(WhatsAppService $whatsappService, AISalesAgentService $aiService)
    {
        $this->whatsappService = $whatsappService;
        $this->aiService = $aiService;
    }

    /**
     * Meta Cloud API Webhook Verification Endpoint (GET)
     */
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        $settings = Setting::first();
        $expectedToken = $settings->whatsapp_verify_token ?? 'ai_sales_agent_webhook_secret_2026';

        if ($mode === 'subscribe' && $token === $expectedToken) {
            Log::info("WhatsApp Webhook Verified Successfully with token: {$token}");
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        Log::warning("WhatsApp Webhook Verification Failed. Expected: {$expectedToken}, Got: {$token}");
        return response('Forbidden', 403);
    }

    /**
     * Meta Cloud API Incoming Events Endpoint (POST)
     */
    public function handle(Request $request)
    {
        $payload = $request->all();
        Log::info('Incoming WhatsApp Webhook Payload:', $payload);

        $parsed = $this->whatsappService->parseInboundWebhook($payload);
        if (!$parsed) {
            return response()->json(['status' => 'ignored'], 200);
        }

        // 1. Handle Message Status Updates (delivered, read)
        if ($parsed['type'] === 'status') {
            if (!empty($parsed['message_id'])) {
                Message::where('whatsapp_message_id', $parsed['message_id'])
                    ->update(['delivery_status' => $parsed['status']]);
            }
            return response()->json(['status' => 'status_updated'], 200);
        }

        // 2. Handle Inbound Message from Lead
        if ($parsed['type'] === 'message') {
            $senderPhone = $parsed['from'];
            $cleanPhone = preg_replace('/[^0-9]/', '', $senderPhone);
            $contactName = $parsed['contact_name'] ?? 'WhatsApp Lead';
            $messageBody = $parsed['body'] ?? '';
            $msgId = $parsed['message_id'];

            // Find or create Lead
            $lead = Lead::firstOrCreate(
                ['whatsapp_id' => $cleanPhone],
                [
                    'phone_number' => '+' . $cleanPhone,
                    'name' => $contactName,
                    'status' => 'NEW',
                    'temperature' => 'WARM',
                    'qualification_score' => 50,
                    'ai_enabled' => true,
                    'source' => 'WhatsApp Inbound',
                    'last_message_at' => now(),
                ]
            );

            // Find or create Conversation
            $conversation = Conversation::firstOrCreate(
                ['lead_id' => $lead->id],
                [
                    'channel' => 'whatsapp',
                    'status' => 'active',
                    'is_ai_handled' => $lead->ai_enabled,
                    'last_message_preview' => substr($messageBody, 0, 150),
                    'last_sender_type' => 'lead',
                    'last_message_at' => now(),
                ]
            );

            // Store Inbound Message
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'lead_id' => $lead->id,
                'sender_type' => 'lead',
                'sender_name' => $contactName,
                'message_type' => $parsed['message_type'] ?? 'text',
                'content' => $messageBody,
                'whatsapp_message_id' => $msgId,
                'delivery_status' => 'received',
                'raw_payload' => $parsed['raw'] ?? [],
            ]);

            // Update conversation preview
            $conversation->update([
                'last_message_preview' => substr($messageBody, 0, 150),
                'last_sender_type' => 'lead',
                'unread_count' => $conversation->unread_count + 1,
                'last_message_at' => now(),
            ]);

            $lead->update(['last_message_at' => now()]);

            // Mark incoming message as read in WhatsApp
            if ($msgId) {
                $this->whatsappService->markMessageAsRead($msgId);
            }

            // Trigger AI Sales Agent processing
            if ($lead->ai_enabled) {
                $this->aiService->processInboundMessage($lead, $conversation, $messageBody);
            }

            return response()->json(['status' => 'processed'], 200);
        }

        return response()->json(['status' => 'ok'], 200);
    }
}
