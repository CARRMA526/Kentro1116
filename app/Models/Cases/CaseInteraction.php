<?php

namespace App\Models\Cases;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CaseInteraction extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'case_interactions';

    protected $fillable = [
        'case_ticket_id','user_id','body','interacted_at',
    ];

    protected $casts = [
        'interacted_at' => 'datetime',
    ];

    public function ticket(): BelongsTo { return $this->belongsTo(CaseTicket::class, 'case_ticket_id'); }
    public function user(): BelongsTo   { return $this->belongsTo(\App\Models\User::class); }
    public function files(): HasMany    { return $this->hasMany(CaseInteractionFile::class, 'case_interaction_id'); }
}