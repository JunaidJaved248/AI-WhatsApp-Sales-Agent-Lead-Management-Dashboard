<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'lead_id',
        'sender_type',
        'sender_name',
        'message_type',
        'content',
        'media_url',
        'media_caption',
        'whatsapp_message_id',
        'delivery_status',
        'tool_calls',
        'interactive_data',
        'raw_payload',
    ];

    protected $casts = [
        'tool_calls' => 'array',
        'interactive_data' => 'array',
        'raw_payload' => 'array',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
