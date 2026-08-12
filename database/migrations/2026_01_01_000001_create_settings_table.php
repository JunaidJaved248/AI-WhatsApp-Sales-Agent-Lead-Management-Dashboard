<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('Nexus Sales AI');
            $table->string('industry')->nullable()->default('B2B SaaS / Enterprise');
            $table->string('timezone')->default('America/New_York');
            $table->string('currency')->default('USD');
            $table->string('currency_symbol')->default('$');
            
            // WhatsApp Meta Cloud API Configuration
            $table->string('whatsapp_phone_number_id')->nullable();
            $table->string('whatsapp_business_account_id')->nullable();
            $table->text('whatsapp_access_token')->nullable();
            $table->string('whatsapp_verify_token')->default('ai_sales_agent_webhook_secret_2026');
            $table->string('whatsapp_phone_display')->nullable()->default('+1 (555) 019-2834');
            $table->string('whatsapp_api_version')->default('v20.0');
            $table->boolean('whatsapp_connected')->default(true);

            // AI Sales Agent Personality & LLM Config
            $table->string('ai_provider')->default('openai'); // openai, claude, gemini, deepseek, custom
            $table->text('ai_api_key')->nullable();
            $table->string('ai_model')->default('gpt-4o-mini');
            $table->string('ai_persona_name')->default('Sophia');
            $table->string('ai_persona_title')->default('Senior Solutions Specialist');
            $table->text('ai_system_prompt')->nullable();
            $table->string('ai_tone')->default('consultative'); // consultative, friendly, assertive, executive
            $table->float('ai_temperature')->default(0.7);
            $table->integer('ai_max_tokens')->default(600);
            $table->boolean('ai_auto_pilot')->default(true); // Global switch
            $table->boolean('ai_qualify_leads')->default(true);
            $table->boolean('ai_book_meetings')->default(true);
            $table->boolean('ai_human_escalation_enabled')->default(true);
            $table->text('business_hours')->nullable();
            $table->text('fallback_message')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
