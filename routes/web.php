<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LiveChatController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\SimulatorController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\SequenceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\AuthController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.submit');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');
Route::get('quick-login', [AuthController::class, 'quickLogin'])->name('quick-login');

// Root redirect
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Authenticated Application Routes (with fallback for demo convenience)
Route::middleware([])->group(function () {
    // Executive Dashboard
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Real-Time WhatsApp Live Chat & Human Takeover
    Route::get('live-chat', [LiveChatController::class, 'index'])->name('live-chat.index');
    Route::post('live-chat/send', [LiveChatController::class, 'sendMessage'])->name('live-chat.send');
    Route::post('live-chat/toggle-ai', [LiveChatController::class, 'toggleAI'])->name('live-chat.toggle-ai');
    Route::post('live-chat/suggestions', [LiveChatController::class, 'generateCopilotSuggestions'])->name('live-chat.suggestions');
    Route::post('live-chat/summarize', [LiveChatController::class, 'summarizeConversation'])->name('live-chat.summarize');

    // CRM Lead Management & Kanban Pipeline
    Route::get('leads/kanban', [LeadController::class, 'kanban'])->name('leads.kanban');
    Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
    Route::post('leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::put('leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::post('leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');

    // WhatsApp Chat & AI Sandbox Simulator
    Route::get('simulator', [SimulatorController::class, 'index'])->name('simulator.index');
    Route::post('simulator/send', [SimulatorController::class, 'simulateInboundMessage'])->name('simulator.send');
    Route::post('simulator/reset', [SimulatorController::class, 'resetSession'])->name('simulator.reset');

    // RAG Knowledge Base & Products Catalog
    Route::get('knowledge-base', [KnowledgeBaseController::class, 'index'])->name('knowledge-base.index');
    Route::post('knowledge-base/product', [KnowledgeBaseController::class, 'storeProduct'])->name('knowledge-base.product.store');
    Route::delete('knowledge-base/product/{product}', [KnowledgeBaseController::class, 'deleteProduct'])->name('knowledge-base.product.delete');
    Route::post('knowledge-base/entry', [KnowledgeBaseController::class, 'storeKnowledge'])->name('knowledge-base.entry.store');
    Route::delete('knowledge-base/entry/{knowledgeBase}', [KnowledgeBaseController::class, 'deleteKnowledge'])->name('knowledge-base.entry.delete');
    Route::post('knowledge-base/persona', [KnowledgeBaseController::class, 'updatePersona'])->name('knowledge-base.persona.update');

    // Automated Sequences & Broadcasts
    Route::get('sequences', [SequenceController::class, 'index'])->name('sequences.index');
    Route::post('sequences', [SequenceController::class, 'storeSequence'])->name('sequences.store');
    Route::post('sequences/{sequence}/toggle', [SequenceController::class, 'toggleSequence'])->name('sequences.toggle');
    Route::post('sequences/campaign', [SequenceController::class, 'storeCampaign'])->name('sequences.campaign.store');

    // Settings & WhatsApp API Configuration
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('settings/team', [SettingController::class, 'storeTeamMember'])->name('settings.team.store');
});
