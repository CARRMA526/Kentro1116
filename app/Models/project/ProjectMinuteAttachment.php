<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMinuteAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_minute_id','disk','path','filename','mime','size_bytes'
    ];

    public function minute(): BelongsTo
    {
        return $this->belongsTo(ProjectMinute::class, 'project_minute_id');
    }
}
