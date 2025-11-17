<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingComment extends Model
{
    protected $fillable = ['training_id','user_id','body'];

    public function training(): BelongsTo { return $this->belongsTo(Training::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}