<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'channel',
        'status',
        'last_message_preview',
        'last_sender_type',
        'unread_count',
        'is_ai_handled',
        'last_message_at',
    ];

    protected $casts = [
        'unread_count' => 'integer',
        'is_ai_handled' => 'boolean',
        'last_message_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at', 'asc');
    }
}
