<?php


namespace App\Models\Cases;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseInteractionFile extends Model
{
    use HasFactory;

    protected $table = 'case_interaction_files';

    protected $fillable = [
        'case_interaction_id','disk','path','original_name','mime','size',
    ];

    public function interaction(): BelongsTo
    {
        return $this->belongsTo(CaseInteraction::class, 'case_interaction_id');
    }
}