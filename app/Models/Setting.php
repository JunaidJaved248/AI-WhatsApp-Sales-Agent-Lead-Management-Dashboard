<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'industry',
        'timezone',
        'currency',
        'currency_symbol',
        'whatsapp_phone_number_id',
        'whatsapp_business_account_id',
        'whatsapp_access_token',
        'whatsapp_verify_token',
        'whatsapp_phone_display',
        'whatsapp_api_version',
        'whatsapp_connected',
        'ai_provider',
        'ai_api_key',
        'ai_model',
        'ai_persona_name',
        'ai_persona_title',
        'ai_system_prompt',
        'ai_tone',
        'ai_temperature',
        'ai_max_tokens',
        'ai_auto_pilot',
        'ai_qualify_leads',
        'ai_book_meetings',
        'ai_human_escalation_enabled',
        'business_hours',
        'fallback_message',
    ];

    protected $casts = [
        'whatsapp_connected' => 'boolean',
        'ai_auto_pilot' => 'boolean',
        'ai_qualify_leads' => 'boolean',
        'ai_book_meetings' => 'boolean',
        'ai_human_escalation_enabled' => 'boolean',
        'ai_temperature' => 'float',
        'ai_max_tokens' => 'integer',
    ];
}
