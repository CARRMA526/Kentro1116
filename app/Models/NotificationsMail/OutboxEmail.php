<?php

namespace App\Models\NotificationsMail;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboxEmail extends Model
{
    public const ST_QUEUED     = 'queued';
    public const ST_SENDING    = 'sending';
    public const ST_SENT       = 'sent';
    public const ST_DELIVERED  = 'delivered';
    public const ST_BOUNCED    = 'bounced';
    public const ST_FAILED     = 'failed';
    public const ST_SUPPRESSED = 'suppressed';

    protected $fillable = [
        'event_type_id','rule_id','template_id','event_log_id',
        'to_email','cc','bcc','subject','body_html',
        'status','provider','provider_message_id','attempts',
        'queued_at','sent_at','delivered_at','last_error',
        'dedupe_key','batch_id'
    ];

    protected $casts = [
        'cc'          => 'array',
        'bcc'         => 'array',
        'attempts'    => 'integer',
        'queued_at'   => 'datetime',
        'sent_at'     => 'datetime',
        'delivered_at'=> 'datetime',
    ];

    public function eventType(): BelongsTo { return $this->belongsTo(EventType::class); }
    public function rule(): BelongsTo      { return $this->belongsTo(NotificationRule::class, 'rule_id'); }
    public function template(): BelongsTo  { return $this->belongsTo(EmailTemplate::class, 'template_id'); }
    public function event(): BelongsTo     { return $this->belongsTo(EventLog::class, 'event_log_id'); }
}
