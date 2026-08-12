<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'whatsapp_id',
        'phone_number',
        'name',
        'email',
        'company',
        'job_title',
        'status',
        'temperature',
        'qualification_score',
        'deal_value',
        'estimated_budget',
        'timeline',
        'pain_points',
        'requirements_summary',
        'qualification_reasons',
        'decision_maker',
        'ai_enabled',
        'human_takeover_at',
        'assigned_user_id',
        'tags',
        'custom_fields',
        'source',
        'last_message_at',
    ];

    protected $casts = [
        'qualification_score' => 'integer',
        'deal_value' => 'decimal:2',
        'decision_maker' => 'boolean',
        'ai_enabled' => 'boolean',
        'tags' => 'array',
        'custom_fields' => 'array',
        'human_takeover_at' => 'datetime',
        'last_message_at' => 'datetime',
    ];

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest();
    }

    /**
     * Get temperature badge color or icon helper
     */
    public function getTemperatureBadgeAttribute(): array
    {
        return match ($this->temperature) {
            'HOT' => ['label' => 'Hot 🔥', 'class' => 'bg-rose-500/10 text-rose-400 border-rose-500/30'],
            'WARM' => ['label' => 'Warm ⚡', 'class' => 'bg-amber-500/10 text-amber-400 border-amber-500/30'],
            default => ['label' => 'Cold ❄️', 'class' => 'bg-blue-500/10 text-blue-400 border-blue-500/30'],
        };
    }
}
