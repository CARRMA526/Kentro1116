<?php

namespace App\Models\NotificationsMail;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationRuleRecipient extends Model
{
    public const TYPE_USER    = 'user';
    public const TYPE_ROLE    = 'role';
    public const TYPE_EMAIL   = 'email';
    public const TYPE_OWNER   = 'owner';
    public const TYPE_ASSIGNEE= 'assignee';
    public const TYPE_TEAM    = 'team';

    protected $fillable = [
        'rule_id','type','ref_id','email','is_cc','is_bcc'
    ];

    protected $casts = [
        'ref_id' => 'integer',
        'is_cc'  => 'boolean',
        'is_bcc' => 'boolean',
    ];

    public function rule(): BelongsTo {
        return $this->belongsTo(NotificationRule::class, 'rule_id');
    }
}
