<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Setting;
use App\Models\Lead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\KnowledgeBase;
use App\Services\AISalesAgentService;

class WhatsAppSalesAgentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Ensure default setting exists
        Setting::firstOrCreate(['id' => 1], [
            'company_name' => 'Nexus Enterprise AI',
            'whatsapp_verify_token' => 'ai_sales_agent_webhook_secret_2026',
            'ai_persona_name' => 'Sophia',
            'ai_auto_pilot' => true,
        ]);
    }

    /**
     * Test Meta WhatsApp Webhook Verification (GET)
     */
    public function test_meta_whatsapp_webhook_verification(): void
    {
        $response = $this->get('/api/v1/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=ai_sales_agent_webhook_secret_2026&hub_challenge=CHALLENGE_CODE_12345');

        $response->assertStatus(200);
        $this->assertEquals('CHALLENGE_CODE_12345', $response->getContent());
    }

    /**
     * Test Meta WhatsApp Webhook Rejection on Invalid Token
     */
    public function test_meta_whatsapp_webhook_rejected_on_invalid_token(): void
    {
        $response = $this->get('/api/v1/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=wrong_token&hub_challenge=123');
        $response->assertStatus(403);
    }

    /**
     * Test Incoming WhatsApp Inbound Message Ingestion & Autonomous AI reply
     */
    public function test_incoming_whatsapp_message_ingestion_and_ai_reply(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'id' => '192837465019283',
                    'changes' => [
                        [
                            'value' => [
                                'messaging_product' => 'whatsapp',
                                'metadata' => [
                                    'display_phone_number' => '+15550192834',
                                    'phone_number_id' => '109283746501928',
                                ],
                                'contacts' => [
                                    [
                                        'profile' => ['name' => 'Carlos Hernandez'],
                                        'wa_id' => '14155559999',
                                    ]
                                ],
                                'messages' => [
                                    [
                                        'from' => '14155559999',
                                        'id' => 'wamid.HBgLMTQxNTU1NTk5OTkVAgASGBQzQUI0RTY3',
                                        'timestamp' => '1723456789',
                                        'text' => ['body' => 'Hello, what are your pricing plans for enterprise teams?'],
                                        'type' => 'text',
                                    ]
                                ]
                            ],
                            'field' => 'messages'
                        ]
                    ]
                ]
            ]
        ];

        $response = $this->postJson('/api/v1/whatsapp/webhook', $payload);
        $response->assertStatus(200);

        // Verify Lead is created in database
        $lead = Lead::where('whatsapp_id', '14155559999')->first();
        $this->assertNotNull($lead);
        $this->assertEquals('Carlos Hernandez', $lead->name);

        // Verify conversation and messages exist
        $conversation = Conversation::where('lead_id', $lead->id)->first();
        $this->assertNotNull($conversation);

        $messages = Message::where('conversation_id', $conversation->id)->get();
        $this->assertGreaterThanOrEqual(2, $messages->count()); // Inbound message + AI outbound reply
    }

    /**
     * Test Human Takeover Toggle API
     */
    public function test_human_takeover_toggle(): void
    {
        $lead = Lead::create([
            'whatsapp_id' => '15559998888',
            'phone_number' => '+1 (555) 999-8888',
            'name' => 'Test Prospect',
            'status' => 'AI_ENGAGED',
            'ai_enabled' => true,
        ]);

        $conversation = Conversation::create([
            'lead_id' => $lead->id,
            'channel' => 'whatsapp',
            'status' => 'active',
            'is_ai_handled' => true,
        ]);

        // Toggle to human takeover
        $response = $this->postJson('/api/v1/chat/toggle-ai', [
            'lead_id' => $lead->id,
            'ai_enabled' => false,
        ]);

        $response->assertStatus(200);
        $this->assertFalse($lead->fresh()->ai_enabled);
        $this->assertEquals('HUMAN_TAKEOVER', $lead->fresh()->status);
        $this->assertFalse($conversation->fresh()->is_ai_handled);

        // Toggle back to AI auto-pilot
        $response = $this->postJson('/api/v1/chat/toggle-ai', [
            'lead_id' => $lead->id,
            'ai_enabled' => true,
        ]);

        $response->assertStatus(200);
        $this->assertTrue($lead->fresh()->ai_enabled);
    }

    /**
     * Test Live Chat Manual Message Dispatch
     */
    public function test_manual_agent_message_dispatch(): void
    {
        $lead = Lead::create([
            'whatsapp_id' => '15558887777',
            'phone_number' => '+1 (555) 888-7777',
            'name' => 'Sarah Connor Client',
            'status' => 'QUALIFIED',
        ]);

        $conversation = Conversation::create([
            'lead_id' => $lead->id,
            'channel' => 'whatsapp',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/chat/send', [
            'conversation_id' => $conversation->id,
            'content' => 'Hello Sarah, I will personally prepare your enterprise quote today!',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'human_agent',
            'content' => 'Hello Sarah, I will personally prepare your enterprise quote today!',
        ]);
    }

    /**
     * Test Interactive Simulator Message Processing
     */
    public function test_simulator_inbound_simulation(): void
    {
        $lead = Lead::create([
            'whatsapp_id' => '15550198888',
            'phone_number' => '+1 (555) 019-8888',
            'name' => 'Sandbox Tester',
            'status' => 'AI_ENGAGED',
            'qualification_score' => 60,
        ]);

        $conversation = Conversation::create([
            'lead_id' => $lead->id,
            'channel' => 'web_simulator',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/simulator/send-message', [
            'lead_id' => $lead->id,
            'conversation_id' => $conversation->id,
            'message' => 'Can you please book a demo for tomorrow?',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'user_message',
            'ai_message',
            'ai_result',
            'lead',
        ]);

        // Verify demo booking tool was executed and lead status changed to DEMO_BOOKED
        $this->assertEquals('DEMO_BOOKED', $lead->fresh()->status);
        $this->assertEquals('HOT', $lead->fresh()->temperature);
        $this->assertGreaterThanOrEqual(90, $lead->fresh()->qualification_score);
    }

    /**
     * Test Kanban Stage Movement
     */
    public function test_kanban_stage_movement(): void
    {
        $lead = Lead::create([
            'whatsapp_id' => '15551234567',
            'phone_number' => '+1 (555) 123-4567',
            'name' => 'Kanban Test Lead',
            'status' => 'NEW',
        ]);

        $response = $this->postJson("/leads/{$lead->id}/status", [
            'status' => 'QUALIFIED',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('QUALIFIED', $lead->fresh()->status);
    }
}
