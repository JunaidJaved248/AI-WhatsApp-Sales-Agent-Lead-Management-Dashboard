<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follow_up_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger_event'); // no_reply_2h, no_reply_24h, demo_booked, proposal_sent, cold_lead
            $table->integer('delay_minutes')->default(120);
            $table->text('message_template');
            $table->string('condition_status')->nullable(); // target leads in specific pipeline status
            $table->string('condition_temperature')->nullable(); // HOT, WARM, COLD
            $table->boolean('use_ai_personalization')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('execution_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_sequences');
    }
};
