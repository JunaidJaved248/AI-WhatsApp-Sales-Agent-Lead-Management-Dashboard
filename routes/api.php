<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Controllers\SimulatorController;
use App\Http\Controllers\LiveChatController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // Official Meta WhatsApp Cloud API Webhook Endpoints
    Route::get('whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
    Route::post('whatsapp/webhook', [WhatsAppWebhookController::class, 'handle']);

    // Live Webhook / Chat Sandbox Simulator Endpoints
    Route::prefix('simulator')->group(function () {
        Route::post('send-message', [SimulatorController::class, 'simulateInboundMessage']);
        Route::post('reset-session', [SimulatorController::class, 'resetSession']);
        Route::get('session-state', [SimulatorController::class, 'getSessionState']);
    });

    // Real-time Chat API endpoints
    Route::prefix('chat')->group(function () {
        Route::post('send', [LiveChatController::class, 'sendMessage']);
        Route::post('toggle-ai', [LiveChatController::class, 'toggleAI']);
        Route::post('suggest-replies', [LiveChatController::class, 'generateCopilotSuggestions']);
        Route::post('summarize', [LiveChatController::class, 'summarizeConversation']);
    });
});
