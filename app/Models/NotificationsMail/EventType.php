<?php

namespace App\Models\NotificationsMail;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventType extends Model
{
    protected $fillable = ['key','name','description'];

    public function rules(): HasMany {
        return $this->hasMany(NotificationRule::class);
    }

    public function events(): HasMany {
        return $this->hasMany(EventLog::class);
    }

    public function outbox(): HasMany {
        return $this->hasMany(OutboxEmail::class);
    }
}