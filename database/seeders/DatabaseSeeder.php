<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Setting;
use App\Models\Product;
use App\Models\KnowledgeBase;
use App\Models\Lead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Appointment;
use App\Models\FollowUpSequence;
use App\Models\BroadcastCampaign;
use App\Models\LeadActivity;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Users
        $admin = User::firstOrCreate(['email' => 'admin@nexus.ai'], [
            'name' => 'Alexander Vance',
            'role' => 'admin',
            'phone' => '+1 (555) 100-2001',
            'password' => Hash::make('password123'),
            'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80',
        ]);

        $rep1 = User::firstOrCreate(['email' => 'sarah.connor@nexus.ai'], [
            'name' => 'Sarah Connor',
            'role' => 'agent',
            'phone' => '+1 (555) 100-2002',
            'password' => Hash::make('password123'),
            'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=150&auto=format&fit=crop&q=80',
        ]);

        $rep2 = User::firstOrCreate(['email' => 'marcus.brody@nexus.ai'], [
            'name' => 'Marcus Brody',
            'role' => 'agent',
            'phone' => '+1 (555) 100-2003',
            'password' => Hash::make('password123'),
            'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&auto=format&fit=crop&q=80',
        ]);

        // 2. Seed Settings
        $setting = Setting::firstOrCreate(['id' => 1], [
            'company_name' => 'Nexus Enterprise AI',
            'industry' => 'B2B SaaS & AI Automation',
            'timezone' => 'America/New_York',
            'currency' => 'USD',
            'currency_symbol' => '$',
            'whatsapp_phone_number_id' => '109283746501928',
            'whatsapp_business_account_id' => '192837465019283',
            'whatsapp_verify_token' => 'ai_sales_agent_webhook_secret_2026',
            'whatsapp_phone_display' => '+1 (555) 019-2834',
            'whatsapp_api_version' => 'v20.0',
            'whatsapp_connected' => true,
            'ai_provider' => 'openai',
            'ai_model' => 'gpt-4o-mini',
            'ai_persona_name' => 'Sophia',
            'ai_persona_title' => 'Senior AI Solutions Specialist',
            'ai_system_prompt' => 'You are Sophia, an executive AI sales advisor. You proactively discover customer requirements, showcase product value, overcome pricing objections, and book high-converting product demonstrations.',
            'ai_tone' => 'consultative',
            'ai_temperature' => 0.7,
            'ai_max_tokens' => 600,
            'ai_auto_pilot' => true,
            'ai_qualify_leads' => true,
            'ai_book_meetings' => true,
            'ai_human_escalation_enabled' => true,
        ]);

        // 3. Seed Products Catalog
        $products = [
            [
                'name' => 'Nexus Starter Suite',
                'sku' => 'NEX-START',
                'category' => 'Cloud SaaS',
                'price' => 49.00,
                'billing_period' => 'monthly',
                'description' => 'Ideal for emerging sales teams wanting 24/7 automated WhatsApp lead capture and basic qualification.',
                'features' => ['Up to 1,000 monthly WhatsApp leads', 'Autonomous AI Sales Agent', 'Standard Lead Scoring', 'CSV Export'],
                'stock_status' => 'in_stock',
                'checkout_url' => 'https://buy.stripe.com/demo-starter',
            ],
            [
                'name' => 'Nexus Pro Revenue Accelerator',
                'sku' => 'NEX-PRO',
                'category' => 'Cloud SaaS',
                'price' => 149.00,
                'billing_period' => 'monthly',
                'description' => 'Our flagship plan for growing sales organizations needing deep CRM sync, calendar booking, and live human takeover.',
                'features' => ['Up to 10,000 monthly leads', 'Multi-LLM & Custom RAG Knowledge Base', 'Google Calendar & Cal.com Auto-Booking', 'One-Click Live Human Takeover', 'HubSpot & Salesforce Webhooks'],
                'stock_status' => 'in_stock',
                'checkout_url' => 'https://buy.stripe.com/demo-pro',
            ],
            [
                'name' => 'Nexus Enterprise Autonomous Scale',
                'sku' => 'NEX-ENT',
                'category' => 'Enterprise Custom',
                'price' => 499.00,
                'billing_period' => 'monthly',
                'description' => 'Dedicated custom AI model trained on your company collateral with unlimited WhatsApp traffic and dedicated SLA.',
                'features' => ['Unlimited WhatsApp leads & phone numbers', 'Dedicated Fine-Tuned AI Persona', 'Custom ERP & Database Tool Calling', 'Dedicated Solutions Engineer & 99.99% SLA', 'SOC2 & HIPAA Compliant Data Privacy'],
                'stock_status' => 'enterprise_only',
                'checkout_url' => 'https://buy.stripe.com/demo-enterprise',
            ],
        ];

        foreach ($products as $p) {
            Product::firstOrCreate(['sku' => $p['sku']], $p);
        }

        // 4. Seed Knowledge Base
        $kbItems = [
            [
                'title' => 'Pricing & Volume Discounts FAQ',
                'category' => 'Pricing',
                'content' => 'Starter is $49/mo, Pro is $149/mo, and Enterprise is $499/mo. We offer 20% discount on annual upfront billing. For high-volume teams exceeding 50k conversations/month, custom tiered pricing is available with no hidden Meta markup fees.',
                'keywords' => ['pricing', 'cost', 'discount', 'annual', 'plans', 'tier'],
            ],
            [
                'title' => 'CRM & Webhook Integrations',
                'category' => 'Integrations',
                'content' => 'Nexus natively integrates with HubSpot, Salesforce, Pipedrive, Zoho, and Zapier. Every qualified lead, chat transcript, and qualification score updates in real-time within 200ms via webhooks.',
                'keywords' => ['crm', 'hubspot', 'salesforce', 'zapier', 'webhook', 'api'],
            ],
            [
                'title' => 'WhatsApp Cloud API Setup & Meta Verification',
                'category' => 'Setup & Compliance',
                'content' => 'We use the official Meta WhatsApp Cloud API. We assist with Meta Business verification and green tick verification for qualified enterprise brands. Messages are 100% compliant with WhatsApp Business Messaging Policies.',
                'keywords' => ['meta', 'cloud api', 'verification', 'green tick', 'compliance'],
            ],
            [
                'title' => 'Human Agent Escalation Protocol',
                'category' => 'Operations',
                'content' => 'Whenever a customer asks for a human, indicates complex custom requirements, or when sentiment drops below threshold, the AI agent smoothly tags the lead as HUMAN_TAKEOVER, alerts the assigned sales rep, and pauses automated AI responses.',
                'keywords' => ['human', 'escalation', 'takeover', 'rep', 'support', 'handover'],
            ],
        ];

        foreach ($kbItems as $kb) {
            KnowledgeBase::firstOrCreate(['title' => $kb['title']], $kb);
        }

        // 5. Seed Realistic Leads & Chat Transcripts
        $demoLeads = [
            [
                'whatsapp_id' => '14155550111',
                'phone_number' => '+1 (415) 555-0111',
                'name' => 'Elena Rostova',
                'email' => 'elena@cloudscale.io',
                'company' => 'CloudScale Networks',
                'job_title' => 'VP of Sales',
                'status' => 'QUALIFIED',
                'temperature' => 'HOT',
                'qualification_score' => 92,
                'deal_value' => 5988.00,
                'estimated_budget' => '$5,000 - $10,000 / yr',
                'timeline' => 'Immediate (This Month)',
                'pain_points' => 'Losing inbound WhatsApp leads due to 4-hour delay in rep response times during off-hours.',
                'decision_maker' => true,
                'ai_enabled' => true,
                'assigned_user_id' => $rep1->id,
                'tags' => ['Hot Lead', 'Enterprise', 'Cloud SaaS'],
                'chat' => [
                    ['sender' => 'lead', 'text' => 'Hi, we get around 3,000 inbound leads on WhatsApp every month but our reps take hours to respond. Can this AI respond instantly and book demos?'],
                    ['sender' => 'ai_agent', 'text' => "Hello Elena! 👋 Absolutely! Our AI Sales Specialist responds in under 2 seconds 24/7, qualifies budget and intent, and can immediately book demos on your team's calendar.\n\nFor 3,000 monthly leads, our **Nexus Pro** plan ($149/mo) would handle your entire volume with full HubSpot/Salesforce sync.\n\nWould you like to schedule a 15-minute live demo to see the CRM sync in action?"],
                    ['sender' => 'lead', 'text' => 'Yes, that sounds exactly like what we need. Let us do a demo tomorrow around 3 PM EST.'],
                    ['sender' => 'ai_agent', 'text' => "Fantastic! 🚀 I've reserved a demo slot for tomorrow at 3:00 PM EST with Sarah from our Solutions team.\n\nI have sent the calendar invite to your email: elena@cloudscale.io. Is there anything specific you would like us to prepare?"],
                ],
            ],
            [
                'whatsapp_id' => '14155550222',
                'phone_number' => '+1 (415) 555-0222',
                'name' => 'David Chen',
                'email' => 'd.chen@fintechpulse.com',
                'company' => 'FintechPulse Capital',
                'job_title' => 'Head of Growth',
                'status' => 'DEMO_BOOKED',
                'temperature' => 'HOT',
                'qualification_score' => 95,
                'deal_value' => 12000.00,
                'estimated_budget' => '$1,000 / mo',
                'timeline' => 'Q3 Deployment',
                'pain_points' => 'Needs multi-agent human handover and strict financial data privacy.',
                'decision_maker' => true,
                'ai_enabled' => true,
                'assigned_user_id' => $rep2->id,
                'tags' => ['Fintech', 'VIP Buyer', 'Demo Scheduled'],
                'chat' => [
                    ['sender' => 'lead', 'text' => 'Hello, does your WhatsApp sales agent support multi-agent human takeover and custom CRM webhooks?'],
                    ['sender' => 'ai_agent', 'text' => "Hello David! 👋 Yes, Nexus features seamless **One-Click Human Takeover** — your reps can jump into the live chat anytime, pause the AI, or let the AI assist with smart copilot replies.\n\nWe also provide enterprise webhook dispatching and full REST APIs.\n\nWhat CRM are you connecting to?"],
                    ['sender' => 'lead', 'text' => 'We use Salesforce Enterprise. Also want to confirm if the AI can handle Arabic and Spanish conversations?'],
                    ['sender' => 'ai_agent', 'text' => "Yes! 🌐 The AI automatically detects the customer's language and converses fluently in Arabic, Spanish, French, and over 40+ languages with native cultural phrasing.\n\nShall I book a dedicated Salesforce integration walkthrough for your growth team?"],
                    ['sender' => 'lead', 'text' => 'Yes, please book it.'],
                ],
            ],
            [
                'whatsapp_id' => '14155550333',
                'phone_number' => '+1 (415) 555-0333',
                'name' => 'Mateo Silva',
                'email' => 'mateo@logistix.br',
                'company' => 'Logistix Global',
                'job_title' => 'Commercial Director',
                'status' => 'AI_ENGAGED',
                'temperature' => 'WARM',
                'qualification_score' => 70,
                'deal_value' => 3200.00,
                'estimated_budget' => '$300/mo',
                'timeline' => 'Within 30 days',
                'pain_points' => 'Automating WhatsApp freight quotes & rate lookups.',
                'decision_maker' => false,
                'ai_enabled' => true,
                'assigned_user_id' => $rep1->id,
                'tags' => ['Logistics', 'Warm Lead'],
                'chat' => [
                    ['sender' => 'lead', 'text' => 'Boa tarde, how does the AI quote shipping prices dynamically?'],
                    ['sender' => 'ai_agent', 'text' => "Olá Mateo! 📦 The AI connects directly to your product & service catalog knowledge base to provide instant, accurate pricing, dimensions, and delivery schedules in real-time!\n\nWould you like me to show you how freight companies configure custom pricing matrices?"],
                ],
            ],
            [
                'whatsapp_id' => '14155550444',
                'phone_number' => '+1 (415) 555-0444',
                'name' => 'Sophia Al-Mansoor',
                'email' => 'sophia@aurora-retail.ae',
                'company' => 'Aurora Luxury Retail',
                'job_title' => 'E-Commerce Director',
                'status' => 'PROPOSAL_SENT',
                'temperature' => 'HOT',
                'qualification_score' => 88,
                'deal_value' => 8500.00,
                'estimated_budget' => '$500 - $1,000 / mo',
                'timeline' => 'Immediate',
                'pain_points' => 'WhatsApp VIP personal shopper & abandoned cart recovery.',
                'decision_maker' => true,
                'ai_enabled' => true,
                'assigned_user_id' => $rep2->id,
                'tags' => ['E-Commerce', 'Luxury', 'UAE'],
                'chat' => [
                    ['sender' => 'lead', 'text' => 'Hi, we are looking for a WhatsApp conversational AI for our luxury retail brand in Dubai.'],
                    ['sender' => 'ai_agent', 'text' => "Welcome Sophia! ✨ Nexus is tailored for luxury retail, delivering high-touch VIP consultative recommendations, automated personalized catalog sharing, and white-glove booking.\n\nI have generated a custom proposal for Aurora Luxury Retail. Would you like me to share the link?"],
                    ['sender' => 'lead', 'text' => 'Please send it over to my email.'],
                ],
            ],
            [
                'whatsapp_id' => '14155550555',
                'phone_number' => '+1 (415) 555-0555',
                'name' => 'Tariq Hassan',
                'email' => 'tariq@hassan-realty.com',
                'company' => 'Hassan Real Estate Group',
                'job_title' => 'Managing Broker',
                'status' => 'HUMAN_TAKEOVER',
                'temperature' => 'HOT',
                'qualification_score' => 85,
                'deal_value' => 4500.00,
                'estimated_budget' => '$500/mo',
                'timeline' => 'Next week',
                'pain_points' => 'Needs to speak directly with an account executive regarding custom multi-number routing.',
                'decision_maker' => true,
                'ai_enabled' => false,
                'assigned_user_id' => $rep1->id,
                'tags' => ['Real Estate', 'Human Takeover'],
                'chat' => [
                    ['sender' => 'lead', 'text' => 'I have a complex setup with 12 branch phone numbers. Can I speak to a real human sales engineer?'],
                    ['sender' => 'ai_agent', 'text' => "I've connected you with our Senior Sales Team! 👤 One of our human specialists is reviewing your chat and will jump in right here in a moment.\n\nIn the meantime, feel free to share any specific requirements or questions you have!"],
                    ['sender' => 'human_agent', 'text' => 'Hi Tariq! This is Sarah Connor from the Nexus Enterprise team. I can definitely walk you through multi-number branch routing. What are the best 10 minutes for a quick call?'],
                ],
            ],
            [
                'whatsapp_id' => '14155550666',
                'phone_number' => '+1 (415) 555-0666',
                'name' => 'Jessica Taylor',
                'email' => 'jessica@healthpulse.co',
                'company' => 'HealthPulse Clinics',
                'job_title' => 'Operations Manager',
                'status' => 'WON',
                'temperature' => 'HOT',
                'qualification_score' => 100,
                'deal_value' => 3588.00,
                'estimated_budget' => '$299/mo',
                'timeline' => 'Closed',
                'pain_points' => 'Patient consultation booking via WhatsApp.',
                'decision_maker' => true,
                'ai_enabled' => true,
                'assigned_user_id' => $rep2->id,
                'tags' => ['Won Deal 🏆', 'Healthcare'],
                'chat' => [
                    ['sender' => 'lead', 'text' => 'Just completed our payment for the annual Pro plan! Thank you for the quick setup!'],
                    ['sender' => 'ai_agent', 'text' => "🎉 Welcome to the Nexus family, Jessica! Your account has been provisioned and your onboarding specialist Liam will guide your team's live launch.\n\nFeel free to message us here anytime 24/7!"],
                ],
            ],
            [
                'whatsapp_id' => '14155550777',
                'phone_number' => '+1 (415) 555-0777',
                'name' => 'Oliver Wright',
                'email' => 'oliver@edutechglobal.org',
                'company' => 'EduTech Global',
                'job_title' => 'Admissions Director',
                'status' => 'NEW',
                'temperature' => 'WARM',
                'qualification_score' => 55,
                'deal_value' => 1800.00,
                'estimated_budget' => 'Exploring',
                'timeline' => 'Next month',
                'pain_points' => 'Student enrollment FAQ automation.',
                'decision_maker' => false,
                'ai_enabled' => true,
                'assigned_user_id' => $rep1->id,
                'tags' => ['Education', 'New Inbound'],
                'chat' => [
                    ['sender' => 'lead', 'text' => 'Hi, what are your pricing plans for educational institutes?'],
                    ['sender' => 'ai_agent', 'text' => "Hello Oliver! 👋 We offer our **Starter Suite** at \$49/mo and **Pro Plan** at \$149/mo, with special non-profit and education discounts available!\n\nAre you looking to automate student admission FAQs or course enrollment inquiries?"],
                ],
            ],
        ];

        foreach ($demoLeads as $leadData) {
            $chatHistory = $leadData['chat'];
            unset($leadData['chat']);

            $leadData['last_message_at'] = now()->subMinutes(rand(5, 300));
            $lead = Lead::create($leadData);

            $conversation = Conversation::create([
                'lead_id' => $lead->id,
                'channel' => 'whatsapp',
                'status' => 'active',
                'is_ai_handled' => $lead->ai_enabled,
                'last_message_preview' => end($chatHistory)['text'] ?? 'Conversation active',
                'last_sender_type' => end($chatHistory)['sender'] ?? 'ai_agent',
                'unread_count' => rand(0, 1),
                'last_message_at' => $lead->last_message_at,
            ]);

            foreach ($chatHistory as $idx => $m) {
                Message::create([
                    'conversation_id' => $conversation->id,
                    'lead_id' => $lead->id,
                    'sender_type' => $m['sender'],
                    'sender_name' => $m['sender'] === 'lead' ? $lead->name : ($m['sender'] === 'human_agent' ? 'Sarah Connor' : 'Sophia AI'),
                    'message_type' => 'text',
                    'content' => $m['text'],
                    'whatsapp_message_id' => 'seed_msg_' . $lead->id . '_' . $idx,
                    'delivery_status' => 'read',
                    'created_at' => now()->subMinutes(rand(10, 120)),
                ]);
            }

            // Create appointment for DEMO_BOOKED leads
            if ($lead->status === 'DEMO_BOOKED') {
                Appointment::create([
                    'lead_id' => $lead->id,
                    'user_id' => $rep2->id,
                    'title' => 'VIP Sales Demo & Salesforce Integration',
                    'start_time' => now()->addDay()->setHour(15)->setMinute(0),
                    'end_time' => now()->addDay()->setHour(15)->setMinute(30),
                    'status' => 'scheduled',
                    'meeting_link' => 'https://meet.google.com/xyz-sales-demo',
                    'timezone' => 'America/New_York',
                    'notes' => 'Customer is evaluating multi-language AI and CRM webhook synchronizations.',
                ]);
            }

            // Log activity
            LeadActivity::create([
                'lead_id' => $lead->id,
                'activity_type' => 'ai_qualification',
                'title' => "AI Computed Lead Score {$lead->qualification_score}% ({$lead->temperature})",
                'description' => "Initial discovery and qualification completed via WhatsApp AI agent.",
            ]);
        }

        // 6. Seed Follow Up Sequences
        FollowUpSequence::firstOrCreate(['trigger_event' => 'no_reply_2h'], [
            'name' => 'Smart Re-Engagement (2 Hours Inactive)',
            'trigger_event' => 'no_reply_2h',
            'delay_minutes' => 120,
            'message_template' => 'Hi {{name}}, just checking in to see if you had any questions regarding our {{product}} plan? Happy to share a quick video demo!',
            'condition_status' => 'AI_ENGAGED',
            'condition_temperature' => 'WARM',
            'use_ai_personalization' => true,
            'is_active' => true,
            'execution_count' => 142,
        ]);

        FollowUpSequence::firstOrCreate(['trigger_event' => 'demo_booked'], [
            'name' => 'Demo 1-Hour Reminder & Calendar Link',
            'trigger_event' => 'demo_booked',
            'delay_minutes' => 60,
            'message_template' => 'Hi {{name}}! 🚀 Your live product demo with our team starts in 1 hour. Here is your Google Meet link: https://meet.google.com/xyz-sales-demo. See you soon!',
            'condition_status' => 'DEMO_BOOKED',
            'condition_temperature' => 'HOT',
            'use_ai_personalization' => false,
            'is_active' => true,
            'execution_count' => 68,
        ]);

        // 7. Seed Broadcast Campaign
        BroadcastCampaign::firstOrCreate(['name' => 'Q3 Enterprise Product Launch'], [
            'name' => 'Q3 Enterprise Product Launch',
            'target_segment' => 'hot_leads',
            'message_body' => '⚡ Exclusive early access: We just introduced real-time Autonomous Sales Agent v2.0 with multilingual objection handling! Reply "DEMO" to claim your VIP preview.',
            'status' => 'completed',
            'total_recipients' => 450,
            'sent_count' => 450,
            'delivered_count' => 438,
            'read_count' => 382,
            'replied_count' => 146,
            'scheduled_at' => now()->subDays(2),
        ]);
    }
}
