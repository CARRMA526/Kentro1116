<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformNotification extends Model
{
    protected $table = 'platform_notifications';

    protected $fillable = [
        'title','body','image_path','published_at',
    ];

    protected $casts = [
        'published_at' => 'date',
    ];

    
}