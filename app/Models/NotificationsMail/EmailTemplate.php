<?php

namespace App\Models\NotificationsMail;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailTemplate extends Model
{
    protected $fillable = [
        'key','locale','subject','body_blade','from_name','from_email','variables','is_active'
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
    ];

    public function rules(): HasMany {
        return $this->hasMany(NotificationRule::class, 'template_id');
    }

    public function outbox(): HasMany {
        return $this->hasMany(OutboxEmail::class, 'template_id');
    }
}
