<?php

namespace App\Models\NotificationsMail;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotificationRule extends Model
{
    public const DELIVERY_INSTANT = 'instant';
    public const DELIVERY_DIGEST  = 'digest';

    protected $fillable = [
        'event_type_id','template_id','name','is_enabled','conditions',
        'delivery_mode','quiet_hours','throttle_minutes'
    ];

    protected $casts = [
        'is_enabled'       => 'boolean',
        'conditions'       => 'array',
        'quiet_hours'      => 'array',
        'throttle_minutes' => 'integer',
    ];

    /* Relationships */
    public function eventType(): BelongsTo {
        return $this->belongsTo(EventType::class);
    }

    public function template(): BelongsTo {
        return $this->belongsTo(EmailTemplate::class, 'template_id');
    }

    public function recipients(): HasMany {
        return $this->hasMany(NotificationRuleRecipient::class, 'rule_id');
    }

    public function outbox(): HasMany {
        return $this->hasMany(OutboxEmail::class, 'rule_id');
    }

    /* Scopes */
    public function scopeEnabled(Builder $q): Builder {
        return $q->where('is_enabled', true);
    }

    public function scopeForEvent(Builder $q, int $eventTypeId): Builder {
        return $q->where('event_type_id', $eventTypeId);
    }
}
