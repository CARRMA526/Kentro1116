<?php

namespace App\Models\NotificationsMail;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class EventLog extends Model
{
    protected $table = 'event_log';

    protected $fillable = [
        'event_type_id','entity_type','entity_id','payload','severity','triggered_by'
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function eventType(): BelongsTo {
        return $this->belongsTo(EventType::class);
    }

    public function triggeredBy(): BelongsTo {
        return $this->belongsTo(\App\Models\User::class, 'triggered_by');
    }

    /** Si luego lo quieres morph: usa entity_type/entity_id con MorphTo */
    public function entity(): MorphTo {
        return $this->morphTo(__FUNCTION__, 'entity_type', 'entity_id');
    }

    public function outbox(): HasMany {
        return $this->hasMany(OutboxEmail::class, 'event_log_id');
    }
}
