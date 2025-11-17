<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingLesson extends Model
{
    protected $fillable = [
        'training_id','title','description','kind','source',
        'media_path','media_url','duration_seconds','position','created_by',
    ];

    public function training(): BelongsTo {
        return $this->belongsTo(Training::class);
    }

    public function getMediaUrlAttribute(): ?string
    {
        // Si hay path subido, resolvemos Storage::url; si no, devolvemos la URL externa
        if ($this->attributes['media_path']) {
            return \Storage::disk('public')->url($this->attributes['media_path']);
        }
        return $this->attributes['media_url'] ?? null;
    }

    public function progresses() { return $this->hasMany(\App\Models\TrainingLessonProgress::class,'training_lesson_id'); }
}