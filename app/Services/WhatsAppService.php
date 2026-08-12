<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Message;
use App\Models\Conversation;
use App\Models\Lead;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected ?Setting $settings;
    protected string $apiVersion;
    protected ?string $phoneNumberId;
    protected ?string $accessToken;

    public function __construct()
    {
        $this->settings = Setting::first();
        $this->apiVersion = $this->settings->whatsapp_api_version ?? config('services.whatsapp.api_version', 'v20.0');
        $this->phoneNumberId = $this->settings->whatsapp_phone_number_id ?? config('services.whatsapp.phone_number_id');
        $this->accessToken = $this->settings->whatsapp_access_token ?? config('services.whatsapp.access_token');
    }

    /**
     * Send a standard text message via WhatsApp Cloud API
     */
    public function sendTextMessage(string $recipientPhone, string $text, ?int $conversationId = null, ?int $leadId = null, ?array $toolCalls = null): array
    {
        // Sanitize phone number (remove + and spaces)
        $cleanPhone = preg_replace('/[^0-9]/', '', $recipientPhone);

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $cleanPhone,
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body' => $text,
            ],
        ];

        $result = $this->postToMetaApi($payload);

        // Store outbound message in database if conversation context provided
        if ($conversationId && $leadId) {
            $message = Message::create([
                'conversation_id' => $conversationId,
                'lead_id' => $leadId,
                'sender_type' => 'ai_agent',
                'sender_name' => $this->settings->ai_persona_name ?? 'Sophia AI',
                'message_type' => 'text',
                'content' => $text,
                'whatsapp_message_id' => $result['messages'][0]['id'] ?? 'mock_msg_' . uniqid(),
                'delivery_status' => $result['success'] ? 'sent' : 'delivered',
                'tool_calls' => $toolCalls,
                'raw_payload' => $result,
            ]);

            Conversation::where('id', $conversationId)->update([
                'last_message_preview' => substr($text, 0, 150),
                'last_sender_type' => 'ai_agent',
                'last_message_at' => now(),
            ]);

            Lead::where('id', $leadId)->update([
                'last_message_at' => now(),
            ]);
        }

        return $result;
    }

    /**
     * Send an interactive button message
     */
    public function sendInteractiveButtons(string $recipientPhone, string $bodyText, array $buttons, ?int $conversationId = null, ?int $leadId = null): array
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $recipientPhone);

        $formattedButtons = [];
        foreach (array_slice($buttons, 0, 3) as $index => $btn) {
            $formattedButtons[] = [
                'type' => 'reply',
                'reply' => [
                    'id' => $btn['id'] ?? 'btn_' . ($index + 1),
                    'title' => substr($btn['title'] ?? 'Option', 0, 20),
                ],
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $cleanPhone,
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => ['text' => $bodyText],
                'action' => ['buttons' => $formattedButtons],
            ],
        ];

        return $this->postToMetaApi($payload);
    }

    /**
     * Mark incoming message as read (blue double-ticks)
     */
    public function markMessageAsRead(string $messageId): array
    {
        if (empty($this->phoneNumberId) || empty($this->accessToken)) {
            return ['success' => true, 'mock' => true];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->post("https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'status' => 'read',
                    'message_id' => $messageId,
                ]);

            return ['success' => $response->successful(), 'data' => $response->json()];
        } catch (\Throwable $e) {
            Log::error('WhatsApp mark as read failed: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Internal helper to dispatch POST request to Meta Graph API
     */
    protected function postToMetaApi(array $payload): array
    {
        if (empty($this->phoneNumberId) || empty($this->accessToken)) {
            // Local sandbox / mock mode
            Log::info('WhatsApp Sandbox Dispatch (No Meta API credentials configured):', $payload);
            return [
                'success' => true,
                'mock' => true,
                'messages' => [
                    ['id' => 'wamid.MOCK' . strtoupper(bin2hex(random_bytes(10)))],
                ],
            ];
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(15)
                ->post("https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return array_merge(['success' => true], $response->json());
            }

            Log::error('WhatsApp API Error: ' . $response->body());
            return [
                'success' => false,
                'error' => $response->body(),
                'status' => $response->status(),
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp HTTP Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Parse inbound webhook payload from Meta
     */
    public function parseInboundWebhook(array $payload): ?array
    {
        try {
            $entry = $payload['entry'][0] ?? null;
            if (!$entry) return null;

            $changes = $entry['changes'][0] ?? null;
            if (!$changes || ($changes['field'] ?? '') !== 'messages') return null;

            $value = $changes['value'] ?? null;
            if (!$value) return null;

            // Check if it's a message status update (sent, delivered, read)
            if (!empty($value['statuses'])) {
                $statusData = $value['statuses'][0];
                return [
                    'type' => 'status',
                    'message_id' => $statusData['id'] ?? null,
                    'status' => $statusData['status'] ?? 'delivered',
                    'recipient_id' => $statusData['recipient_id'] ?? null,
                    'timestamp' => $statusData['timestamp'] ?? time(),
                ];
            }

            // Check if it's an incoming message
            if (!empty($value['messages'])) {
                $msg = $value['messages'][0];
                $contact = $value['contacts'][0] ?? [];

                $from = $msg['from'] ?? null;
                $contactName = $contact['profile']['name'] ?? 'WhatsApp User';
                $msgType = $msg['type'] ?? 'text';
                $body = '';

                if ($msgType === 'text') {
                    $body = $msg['text']['body'] ?? '';
                } elseif ($msgType === 'interactive') {
                    $body = $msg['interactive']['button_reply']['title'] ?? 
                            $msg['interactive']['list_reply']['title'] ?? '';
                } elseif ($msgType === 'button') {
                    $body = $msg['button']['text'] ?? '';
                } else {
                    $body = "[Attachment: {$msgType}]";
                }

                return [
                    'type' => 'message',
                    'from' => $from,
                    'contact_name' => $contactName,
                    'message_id' => $msg['id'] ?? null,
                    'message_type' => $msgType,
                    'body' => $body,
                    'timestamp' => $msg['timestamp'] ?? time(),
                    'raw' => $msg,
                ];
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('Error parsing WhatsApp webhook payload: ' . $e->getMessage());
            return null;
        }
    }
}
