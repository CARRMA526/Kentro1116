<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Task extends Model
{
    protected $fillable = [
        'user_id', 'title', 'description', 'date', 'status', 'due_date', 'position',
    ];

    protected $casts = [
        'date'     => 'date',
        'due_date' => 'date',
    ];

    /** Solo tareas del usuario autenticado */
    public function scopeOwned($q)
    {
        return $q->where('user_id', Auth::id());
    }
}