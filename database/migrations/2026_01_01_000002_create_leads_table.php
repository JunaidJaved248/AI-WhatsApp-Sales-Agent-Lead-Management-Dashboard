<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('whatsapp_id')->index(); // phone number formatted as whatsapp id
            $table->string('phone_number')->index();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('company')->nullable();
            $table->string('job_title')->nullable();
            
            // CRM Status & Pipeline Stage
            $table->string('status')->default('NEW')->index(); // NEW, AI_ENGAGED, QUALIFIED, DEMO_BOOKED, PROPOSAL_SENT, NEGOTIATION, WON, LOST, HUMAN_TAKEOVER
            $table->string('temperature')->default('WARM')->index(); // HOT, WARM, COLD
            $table->unsignedTinyInteger('qualification_score')->default(50); // 0 - 100
            $table->decimal('deal_value', 12, 2)->default(0.00);
            
            // AI Qualification Breakdown
            $table->string('estimated_budget')->nullable();
            $table->string('timeline')->nullable();
            $table->text('pain_points')->nullable();
            $table->text('requirements_summary')->nullable();
            $table->text('qualification_reasons')->nullable();
            $table->boolean('decision_maker')->nullable();
            
            // AI & Human Handover State
            $table->boolean('ai_enabled')->default(true);
            $table->timestamp('human_takeover_at')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            
            // Metadata & Tags
            $table->json('tags')->nullable();
            $table->json('custom_fields')->nullable();
            $table->string('source')->default('WhatsApp Inbound');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
