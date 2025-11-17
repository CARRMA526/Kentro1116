<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['user_id','body','tagged_user_id','tagged_user_view'];

    protected $appends = ['formatted_body', 'created_at_iso'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    // Autor
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    // Usuario etiquetado (opcional)
    public function taggedUser(): BelongsTo {
        return $this->belongsTo(User::class, 'tagged_user_id');
    }

    // Reemplaza -INC00002- por un "botón/enlace" que dispara el modal del incidente
    public function getFormattedBodyAttribute(): string
    {
        // Escapar todo el texto primero
        $safe = e($this->body);

        // Buscar patrones -INC12345- (tamaño flexible de dígitos)
        $html = preg_replace_callback('/-INC(\d+)-/i', function ($m) {
            $code = 'INC'.$m[1];           // INC00002
            $label = '-'.$code.'-';
            // Botón que dispara un evento del navegador; el listener abre TU modal existente
            return '<button type="button" class="inc-link underline text-emerald-700"
                        data-code="'.$code.'">'.$label.'</button>';
        }, $safe);

        return $html;
    }

    public function getCreatedAtIsoAttribute(): ?string
    {
        return $this->created_at?->toIso8601String(); // e.g. 2025-09-09T00:54:42-03:00
    }
}