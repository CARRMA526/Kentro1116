<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentShare extends Model
{
    protected $table = 'document_shares';

    protected $fillable = [
        'node_id','user_id','can_read','can_write','can_share',
    ];

    protected $casts = [
        'can_read'  => 'bool',
        'can_write' => 'bool',
        'can_share' => 'bool',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(DocumentNode::class, 'node_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
