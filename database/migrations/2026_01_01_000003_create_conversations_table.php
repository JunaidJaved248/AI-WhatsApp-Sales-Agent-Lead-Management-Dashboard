<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->string('channel')->default('whatsapp'); // whatsapp, web_simulator
            $table->string('status')->default('active'); // active, closed, archived
            $table->text('last_message_preview')->nullable();
            $table->string('last_sender_type')->nullable(); // lead, ai_agent, human_agent
            $table->unsignedInteger('unread_count')->default(0);
            $table->boolean('is_ai_handled')->default(true);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
