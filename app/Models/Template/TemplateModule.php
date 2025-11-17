<?php

namespace App\Models\Template;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
USE App\Models\Template\Template;

class TemplateModule extends Model
{
    use HasFactory;

    protected $table = 'template_modules';

    // Estados normalizados
    public const STATUS_APAGADO      = 'Apagado';
    public const STATUS_PRENDIDO     = 'Prendido';
    public const STATUS_MODIFICADO   = 'Modificado';
    public const STATUS_NO_INSTALADO = 'No instalado';

    protected $fillable = [
        'template_id',
        'code',
        'name',
        'description',
        'status',
        'photo_path',
        'attachments',
        'tests',
        'notes',
        'created_by',
        'modified_by',
    ];

    protected $casts = [
        'attachments' => 'array',
        'tests'       => 'array',
        'notes'       => 'array',
    ];

    /* Relaciones */
    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function modifier()
    {
        return $this->belongsTo(\App\Models\User::class, 'modified_by');
    }

    /* Scopes útiles */
    public function scopeForTemplate($q, int $templateId)
    {
        return $q->where('template_id', $templateId);
    }

    public function scopeWithStatus($q, ?string $status)
    {
        return $status ? $q->where('status', $status) : $q;
    }

    /* Helpers */
    public function hasDocs(): bool
    {
        $attachments = $this->attachments ?? [];
        foreach ($attachments as $a) {
            // acepta "kind" o "type" = 'doc' si existe, si no considera cualquier attachment como doc
            if (($a['kind'] ?? $a['type'] ?? 'doc') === 'doc') {
                return true;
            }
        }
        return false;
    }

    public function hasTests(): bool
    {
        return !empty($this->tests);
    }
}
