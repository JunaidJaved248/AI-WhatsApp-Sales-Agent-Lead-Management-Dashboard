<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FollowUpSequence extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trigger_event',
        'delay_minutes',
        'message_template',
        'condition_status',
        'condition_temperature',
        'use_ai_personalization',
        'is_active',
        'execution_count',
    ];

    protected $casts = [
        'delay_minutes' => 'integer',
        'use_ai_personalization' => 'boolean',
        'is_active' => 'boolean',
        'execution_count' => 'integer',
    ];
}
