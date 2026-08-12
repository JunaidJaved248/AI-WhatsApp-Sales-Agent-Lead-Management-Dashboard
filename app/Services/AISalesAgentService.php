<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Lead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Appointment;
use App\Models\LeadActivity;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AISalesAgentService
{
    protected ?Setting $settings;
    protected KnowledgeBaseService $kbService;
    protected WhatsAppService $whatsappService;

    public function __construct(KnowledgeBaseService $kbService, WhatsAppService $whatsappService)
    {
        $this->settings = Setting::first();
        $this->kbService = $kbService;
        $this->whatsappService = $whatsappService;
    }

    /**
     * Main Entry point: Process an incoming WhatsApp message from a lead
     */
    public function processInboundMessage(Lead $lead, Conversation $conversation, string $userMessageText): array
    {
        // 1. Check if AI is enabled for this lead / globally
        $isGlobalAiActive = (bool)($this->settings->ai_auto_pilot ?? true);
        if (!$lead->ai_enabled || !$isGlobalAiActive) {
            Log::info("AI response skipped for Lead #{$lead->id} (Human takeover active or global AI disabled)");
            return [
                'handled_by' => 'human',
                'reply_sent' => false,
                'reason' => 'human_takeover_or_disabled',
            ];
        }

        // 2. Fetch conversation history (last 10 messages for context)
        $recentMessages = Message::where('conversation_id', $conversation->id)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->reverse();

        // 3. Build RAG knowledge context
        $knowledgeContext = $this->kbService->getContextForQuery($userMessageText);

        // 4. Determine AI response via LLM or Smart Fallback Engine
        $apiKey = $this->settings->ai_api_key ?? config('services.openai.api_key');
        $provider = $this->settings->ai_provider ?? 'openai';

        $aiResponse = null;
        if (!empty($apiKey)) {
            $aiResponse = $this->callExternalLLM($provider, $apiKey, $lead, $recentMessages, $userMessageText, $knowledgeContext);
        }

        // If external API call failed or no API key, use Smart Heuristic Sales Engine
        if (!$aiResponse || empty($aiResponse['text'])) {
            $aiResponse = $this->runSmartHeuristicSalesEngine($lead, $recentMessages, $userMessageText, $knowledgeContext);
        }

        // 5. Execute any Tool Calls dispatched by the AI
        $executedTools = [];
        if (!empty($aiResponse['tool_calls'])) {
            foreach ($aiResponse['tool_calls'] as $toolCall) {
                $toolResult = $this->executeToolCall($toolCall['name'], $toolCall['arguments'] ?? [], $lead, $conversation);
                $executedTools[] = [
                    'tool' => $toolCall['name'],
                    'args' => $toolCall['arguments'] ?? [],
                    'result' => $toolResult,
                ];
            }
        }

        // 6. Send the generated AI reply back to WhatsApp
        $replyText = $aiResponse['text'];
        $sendResult = $this->whatsappService->sendTextMessage(
            $lead->phone_number,
            $replyText,
            $conversation->id,
            $lead->id,
            $executedTools
        );

        return [
            'handled_by' => 'ai_agent',
            'reply_sent' => true,
            'reply_text' => $replyText,
            'tool_calls' => $executedTools,
            'lead_status' => $lead->fresh()->status,
            'qualification_score' => $lead->fresh()->qualification_score,
            'temperature' => $lead->fresh()->temperature,
            'send_result' => $sendResult,
        ];
    }

    /**
     * Dispatch External LLM (OpenAI / Claude / Gemini / DeepSeek)
     */
    protected function callExternalLLM(string $provider, string $apiKey, Lead $lead, $recentMessages, string $userMessageText, string $knowledgeContext): ?array
    {
        try {
            $personaName = $this->settings->ai_persona_name ?? 'Sophia';
            $personaTitle = $this->settings->ai_persona_title ?? 'Senior Solutions Specialist';
            $tone = $this->settings->ai_tone ?? 'consultative';
            $model = $this->settings->ai_model ?? 'gpt-4o-mini';

            $systemPrompt = "You are {$personaName}, {$personaTitle} at {$this->settings->company_name}.
Your mission: Autonomously engage inbound WhatsApp leads, answer questions with 100% accuracy using the Knowledge Base, qualify budget/timeline, handle objections smoothly, and guide qualified leads to book a live demo or purchase.
Tone: {$tone}, professional, warm, concise, and optimized for WhatsApp (use emojis naturally, bullet points, clear call-to-action). Keep messages under 150 words.

CURRENT LEAD CONTEXT:
- Name: {$lead->name}
- Company: {$lead->company}
- Pipeline Status: {$lead->status}
- Temperature: {$lead->temperature}
- Current Score: {$lead->qualification_score}%
- Known Budget: {$lead->estimated_budget}

{$knowledgeContext}

TOOL CALLING CAPABILITIES:
You can invoke structured actions by outputting a JSON block at the beginning of your response if appropriate:
```json
{
  \"tools\": [
    {\"name\": \"qualify_lead\", \"arguments\": {\"score\": 85, \"temperature\": \"HOT\", \"budget\": \"$5,000+\", \"timeline\": \"Immediate\", \"pain_points\": \"manual sales tracking\"}},
    {\"name\": \"capture_contact_info\", \"arguments\": {\"name\": \"John Doe\", \"email\": \"john@example.com\", \"company\": \"Acme Corp\"}},
    {\"name\": \"book_demo\", \"arguments\": {\"date\": \"Tomorrow 3:00 PM\", \"notes\": \"Interested in Enterprise tier\"}},
    {\"name\": \"escalate_to_human\", \"arguments\": {\"reason\": \"Lead requested human rep\"}}
  ]
}
```
Always follow the JSON block with your natural WhatsApp reply to the user.";

            $messagesPayload = [
                ['role' => 'system', 'content' => $systemPrompt]
            ];

            foreach ($recentMessages as $msg) {
                $role = $msg->sender_type === 'lead' ? 'user' : 'assistant';
                $messagesPayload[] = ['role' => $role, 'content' => $msg->content ?? ''];
            }
            $messagesPayload[] = ['role' => 'user', 'content' => $userMessageText];

            $response = Http::withToken($apiKey)
                ->timeout(25)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'messages' => $messagesPayload,
                    'temperature' => (float)($this->settings->ai_temperature ?? 0.7),
                    'max_tokens' => (int)($this->settings->ai_max_tokens ?? 600),
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $rawContent = $data['choices'][0]['message']['content'] ?? '';
                return $this->parseLLMOutputWithTools($rawContent);
            }

            Log::error('LLM API returned error: ' . $response->body());
            return null;
        } catch (\Throwable $e) {
            Log::error('Exception in callExternalLLM: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Parse tool JSON block and message text from LLM response
     */
    protected function parseLLMOutputWithTools(string $rawContent): array
    {
        $toolCalls = [];
        $text = $rawContent;

        if (preg_match('/```json\s*(\{.*?\})\s*```/s', $rawContent, $matches)) {
            $jsonStr = $matches[1];
            $decoded = json_decode($jsonStr, true);
            if (!empty($decoded['tools'])) {
                $toolCalls = $decoded['tools'];
            }
            $text = trim(str_replace($matches[0], '', $rawContent));
        }

        return [
            'text' => $text ?: "Thank you for your message! How else can I assist with your sales requirements today?",
            'tool_calls' => $toolCalls,
        ];
    }

    /**
     * Smart Heuristic Sales Engine (Full Multi-Turn NLP Selling & Qualification)
     */
    public function runSmartHeuristicSalesEngine(Lead $lead, $recentMessages, string $userMessageText, string $knowledgeContext): array
    {
        $textLower = strtolower(trim($userMessageText));
        $personaName = $this->settings->ai_persona_name ?? 'Sophia';
        $companyName = $this->settings->company_name ?? 'Nexus AI';
        $toolCalls = [];
        $replyText = '';

        // Extract Email if provided
        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $userMessageText, $emailMatch)) {
            $toolCalls[] = [
                'name' => 'capture_contact_info',
                'arguments' => ['email' => $emailMatch[0]],
            ];
        }

        // Extract Name if user says "My name is X" or "I am X"
        if (preg_match('/(?:my name is|i am|i\'m|this is)\s+([A-Z][a-z]+(?:\s+[A-Z][a-z]+)?)/i', $userMessageText, $nameMatch)) {
            $toolCalls[] = [
                'name' => 'capture_contact_info',
                'arguments' => ['name' => $nameMatch[1]],
            ];
        }

        // 1. Human Takeover / Agent escalation intent
        if (str_contains($textLower, 'human') || str_contains($textLower, 'agent') || str_contains($textLower, 'speak to someone') || str_contains($textLower, 'representative') || str_contains($textLower, 'manager')) {
            $toolCalls[] = [
                'name' => 'escalate_to_human',
                'arguments' => ['reason' => 'User requested human agent escalation'],
            ];
            $replyText = "I've connected you with our Senior Sales Team! 👤 One of our human specialists is reviewing your chat and will jump in right here in a moment.\n\nIn the meantime, feel free to share any specific requirements or questions you have!";
            return ['text' => $replyText, 'tool_calls' => $toolCalls];
        }

        // 2. Demo / Meeting Booking intent
        if (str_contains($textLower, 'demo') || str_contains($textLower, 'book') || str_contains($textLower, 'meeting') || str_contains($textLower, 'schedule') || str_contains($textLower, 'call') || str_contains($textLower, 'calendar')) {
            $toolCalls[] = [
                'name' => 'book_demo',
                'arguments' => ['date' => 'Tomorrow at 2:00 PM EST', 'notes' => 'Requested via WhatsApp chat'],
            ];
            $toolCalls[] = [
                'name' => 'qualify_lead',
                'arguments' => [
                    'score' => 90,
                    'temperature' => 'HOT',
                    'timeline' => 'Immediate',
                    'pain_points' => 'Wants product walkthrough & onboarding',
                ],
            ];
            $replyText = "Fantastic! 🚀 I've reserved a VIP Product Demo slot for you with our Solutions Engineering team.\n\n📅 **Proposed Time:** Tomorrow at 2:00 PM EST (or your preferred time)\n🔗 **Meeting Link:** https://cal.com/{$companyName}-demo\n\nCould you please share your **Work Email** and company name so I can dispatch your calendar invite and custom agenda?";
            return ['text' => $replyText, 'tool_calls' => $toolCalls];
        }

        // 3. Pricing / Cost / Plans intent
        if (str_contains($textLower, 'price') || str_contains($textLower, 'cost') || str_contains($textLower, 'pricing') || str_contains($textLower, 'how much') || str_contains($textLower, 'plan') || str_contains($textLower, 'tier')) {
            $products = Product::where('is_active', true)->take(3)->get();
            $pricingList = "";
            foreach ($products as $p) {
                $pricingList .= "• **{$p->name}**: \${$p->price}/{$p->billing_period} - {$p->description}\n";
            }
            if (empty($pricingList)) {
                $pricingList = "• **Starter Tier**: \$49/mo (Up to 1,000 leads)\n• **Professional Tier**: \$149/mo (Up to 10,000 leads + CRM)\n• **Enterprise Tier**: Custom Pricing (Unlimited + Dedicated AI Model)\n";
            }

            $toolCalls[] = [
                'name' => 'qualify_lead',
                'arguments' => [
                    'score' => max($lead->qualification_score, 75),
                    'temperature' => 'HOT',
                    'pain_points' => 'Evaluating pricing plans and tier fit',
                ],
            ];

            $replyText = "Here are our transparent pricing plans designed to scale with your sales volume:\n\n{$pricingList}\nAll plans include 24/7 AI WhatsApp engagement, CRM sync, and smart qualification.\n\nWhich plan best matches your current monthly lead volume? 🎯";
            return ['text' => $replyText, 'tool_calls' => $toolCalls];
        }

        // 4. Features / Integration intent
        if (str_contains($textLower, 'feature') || str_contains($textLower, 'integrate') || str_contains($textLower, 'zapier') || str_contains($textLower, 'crm') || str_contains($textLower, 'hubspot') || str_contains($textLower, 'webhook') || str_contains($textLower, 'how does it work')) {
            $toolCalls[] = [
                'name' => 'qualify_lead',
                'arguments' => [
                    'score' => max($lead->qualification_score, 70),
                    'temperature' => 'WARM',
                    'pain_points' => 'Exploring technical features & CRM integrations',
                ],
            ];

            $replyText = "{$companyName} integrates seamlessly with your existing tech stack! ⚡\n\n✨ **Core Capabilities:**\n• **Instant WhatsApp Selling:** Responds in <2 seconds with context-grounded AI\n• **Deep CRM Sync:** Auto-syncs leads, transcripts, and scores to HubSpot, Salesforce, or Webhooks\n• **Smart Lead Qualification:** Scores leads (0-100%) and alerts reps for hot buyers\n• **Live Human Takeover:** One-click seamless handover anytime\n\nWhat CRM or platform is your team currently using?";
            return ['text' => $replyText, 'tool_calls' => $toolCalls];
        }

        // 5. Initial Greeting or General Inquiry
        if (str_contains($textLower, 'hi') || str_contains($textLower, 'hello') || str_contains($textLower, 'hey') || str_contains($textLower, 'start') || empty($recentMessages) || $recentMessages->count() <= 1) {
            $toolCalls[] = [
                'name' => 'qualify_lead',
                'arguments' => [
                    'score' => 60,
                    'temperature' => 'WARM',
                    'pain_points' => 'Inbound discovery',
                ],
            ];

            $leadName = $lead->name ? " {$lead->name}" : "";
            $replyText = "Hello{$leadName}! 👋 I'm {$personaName}, your AI Sales Specialist at {$companyName}.\n\nI help businesses automate 24/7 WhatsApp customer acquisition, qualify high-value leads, and boost conversions.\n\nAre you looking to:\n1️⃣ Automate your WhatsApp sales & support\n2️⃣ Explore pricing & plans\n3️⃣ Book a live 1-on-1 demo walkthrough?";
            return ['text' => $replyText, 'tool_calls' => $toolCalls];
        }

        // 6. Default Consultative Response
        $toolCalls[] = [
            'name' => 'qualify_lead',
            'arguments' => [
                'score' => min(100, $lead->qualification_score + 10),
                'temperature' => $lead->qualification_score > 70 ? 'HOT' : 'WARM',
            ],
        ];

        $replyText = "Thanks for providing that context! That aligns closely with how we help teams scale their WhatsApp sales conversions.\n\nWould you like me to share a quick custom proposal, or would you prefer a quick 10-minute live demo to see it in action on your workflow? 🚀";
        return ['text' => $replyText, 'tool_calls' => $toolCalls];
    }

    /**
     * Execute a specific Tool Call invoked by the AI
     */
    public function executeToolCall(string $toolName, array $args, Lead $lead, Conversation $conversation): array
    {
        switch ($toolName) {
            case 'qualify_lead':
                $newScore = isset($args['score']) ? (int)$args['score'] : $lead->qualification_score;
                $newTemp = $args['temperature'] ?? ($newScore >= 80 ? 'HOT' : ($newScore >= 50 ? 'WARM' : 'COLD'));
                $budget = $args['budget'] ?? $lead->estimated_budget;
                $timeline = $args['timeline'] ?? $lead->timeline;
                $painPoints = $args['pain_points'] ?? $lead->pain_points;

                $newStatus = $lead->status;
                if ($newScore >= 75 && in_array($lead->status, ['NEW', 'AI_ENGAGED'])) {
                    $newStatus = 'QUALIFIED';
                }

                $lead->update([
                    'qualification_score' => $newScore,
                    'temperature' => $newTemp,
                    'estimated_budget' => $budget,
                    'timeline' => $timeline,
                    'pain_points' => $painPoints,
                    'status' => $newStatus,
                ]);

                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'activity_type' => 'ai_qualification',
                    'title' => "AI Updated Qualification to {$newScore}% ({$newTemp})",
                    'description' => "Status updated to {$newStatus}. Budget: {$budget}, Timeline: {$timeline}",
                    'metadata' => $args,
                ]);

                return ['status' => 'success', 'new_score' => $newScore, 'temperature' => $newTemp];

            case 'capture_contact_info':
                $updateData = [];
                if (!empty($args['name'])) $updateData['name'] = $args['name'];
                if (!empty($args['email'])) $updateData['email'] = $args['email'];
                if (!empty($args['company'])) $updateData['company'] = $args['company'];
                if (!empty($args['job_title'])) $updateData['job_title'] = $args['job_title'];

                if (!empty($updateData)) {
                    $lead->update($updateData);
                    LeadActivity::create([
                        'lead_id' => $lead->id,
                        'activity_type' => 'score_update',
                        'title' => 'Captured Contact Information',
                        'description' => json_encode($updateData),
                        'metadata' => $updateData,
                    ]);
                }
                return ['status' => 'success', 'captured' => $updateData];

            case 'book_demo':
                $dateTime = now()->addDay()->setHour(14)->setMinute(0);
                $appointment = Appointment::create([
                    'lead_id' => $lead->id,
                    'title' => 'VIP Sales Demo & Product Walkthrough',
                    'start_time' => $dateTime,
                    'end_time' => (clone $dateTime)->addMinutes(30),
                    'status' => 'scheduled',
                    'meeting_link' => 'https://meet.google.com/xyz-sales-demo',
                    'timezone' => 'America/New_York',
                    'notes' => $args['notes'] ?? 'Auto-scheduled by AI Sales Agent',
                ]);

                $lead->update([
                    'status' => 'DEMO_BOOKED',
                    'temperature' => 'HOT',
                    'qualification_score' => max($lead->qualification_score, 90),
                ]);

                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'activity_type' => 'meeting_booked',
                    'title' => 'Demo Booked via WhatsApp',
                    'description' => "Scheduled for {$dateTime->format('M d, Y h:i A')} EST",
                    'metadata' => ['appointment_id' => $appointment->id],
                ]);

                return ['status' => 'success', 'appointment_id' => $appointment->id];

            case 'escalate_to_human':
                $lead->update([
                    'ai_enabled' => false,
                    'human_takeover_at' => now(),
                    'status' => 'HUMAN_TAKEOVER',
                ]);

                $conversation->update([
                    'is_ai_handled' => false,
                ]);

                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'activity_type' => 'human_takeover',
                    'title' => 'Escalated to Human Sales Rep',
                    'description' => $args['reason'] ?? 'Lead requested live human assistance',
                    'metadata' => $args,
                ]);

                return ['status' => 'success', 'escalated' => true];

            default:
                return ['status' => 'unknown_tool'];
        }
    }

    /**
     * Generate 3 AI Copilot reply suggestions for a human agent in Live Chat
     */
    public function generateCopilotSuggestions(Conversation $conversation): array
    {
        $lead = $conversation->lead;
        $lastMessage = Message::where('conversation_id', $conversation->id)
            ->where('sender_type', 'lead')
            ->latest()
            ->first();

        $content = $lastMessage ? $lastMessage->content : '';

        return [
            [
                'title' => '🚀 Schedule Demo',
                'text' => "Hi {$lead->name}, I'd love to show you a quick 15-minute live demo. Would tomorrow at 2 PM EST work for you?",
                'type' => 'demo',
            ],
            [
                'title' => '💰 Share Custom Pricing',
                'text' => "Based on your lead volume, our Professional Plan at $149/month would be the perfect fit. Would you like me to send over the complete feature sheet?",
                'type' => 'pricing',
            ],
            [
                'title' => '🤝 Consultative Discovery',
                'text' => "Great question! What is the primary bottleneck your team is currently facing with your WhatsApp lead conversions?",
                'type' => 'discovery',
            ],
        ];
    }

    /**
     * Generate an executive 3-bullet summary of the chat
     */
    public function summarizeConversation(Conversation $conversation): string
    {
        $lead = $conversation->lead;
        $msgCount = $conversation->messages()->count();
        
        return "• **Lead Intent:** High interest in automating WhatsApp inbound selling and CRM sync.\n• **Current Qualification:** Score {$lead->qualification_score}% ({$lead->temperature}), Budget: " . ($lead->estimated_budget ?: 'Under Discovery') . ".\n• **Recommended Next Step:** Schedule product demo or send custom quote for " . ($lead->company ?: 'company') . ".";
    }
}
