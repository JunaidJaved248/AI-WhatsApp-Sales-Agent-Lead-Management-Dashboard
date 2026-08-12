<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->string('sender_type')->default('lead'); // lead, ai_agent, human_agent, system
            $table->string('sender_name')->nullable();
            $table->string('message_type')->default('text'); // text, image, document, audio, template, interactive_button
            $table->text('content')->nullable();
            $table->string('media_url')->nullable();
            $table->string('media_caption')->nullable();
            $table->string('whatsapp_message_id')->nullable()->index();
            $table->string('delivery_status')->default('delivered'); // received, sent, delivered, read, failed
            $table->json('tool_calls')->nullable(); // tool invocation metadata by AI
            $table->json('interactive_data')->nullable(); // buttons/lists options
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
