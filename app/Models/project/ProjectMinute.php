<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectMinute extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPES   = ['Reunión','Control','Inicio','Cierre','Cambio','Comité','Paso a soporte','Otro'];
    public const STATUS  = ['Borrador','Pendiente aprobación','Aprobada','Archivada'];

    protected $fillable = [
        'project_id','title','minute_date','location','type','status',
        'prepared_by','reviewed_by','approved_by',
        'content','conclusions','tags','meta',
        'from_template','template_id',
    ];

    protected $casts = [
        'minute_date'   => 'date',
        'tags'          => 'array',
        'meta'          => 'array',
        'from_template' => 'boolean',
    ];

    /* ===== Relaciones ===== */

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ProjectMinuteParticipant::class);
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(ProjectMinuteAgreement::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectMinuteAttachment::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProjectMinuteComment::class);
    }

    /* ===== Scopes de filtrado para listado ===== */

   public function scopeProject($q, $projectId)
{
    if (!$projectId) return $q;
    return $q->where('project_id', $projectId);
}

public function scopeType($q, $type)
{
    if (!$type) return $q;
    return $q->where('type', $type);
}

public function scopeStatus($q, $status)
{
    if (!$status) return $q;
    return $q->where('status', $status);
}

public function scopeDateBetween($q, $from, $to)
{
    if (!$from && !$to) return $q;

    if ($from) $q->whereDate('minute_date','>=',$from);
    if ($to)   $q->whereDate('minute_date','<=',$to);

    return $q;
}

    public function scopeSearch($q, ?string $term)
{
    $term = trim((string) $term);
    if ($term === '') return $q;

    $driver = $q->getConnection()->getDriverName();
    $like = '%'.str_replace(['%','_'], ['\%','\_'], $term).'%';

    // Sólo aplica a Postgres; en otros drivers, usa LIKE/lower
    if ($driver === 'pgsql') {
        // cachea durante 1h si existe la función unaccent
        $hasUnaccent = cache()->remember('db_has_unaccent', 3600, function() use ($q) {
            try {
                $q->getConnection()->select('SELECT unaccent(\'test\')');
                return true;
            } catch (\Throwable $e) {
                return false;
            }
        });

        if ($hasUnaccent) {
            return $q->where(function($qq) use ($like) {
                $qq->whereRaw("unaccent(title) ILIKE unaccent(?)", [$like])
                   ->orWhereRaw("unaccent(regexp_replace(coalesce(content,''), '<[^>]+>', ' ', 'g')) ILIKE unaccent(?)", [$like])
                   ->orWhereRaw("unaccent(regexp_replace(coalesce(conclusions,''), '<[^>]+>', ' ', 'g')) ILIKE unaccent(?)", [$like]);
            });
        }

        // Fallback PG sin unaccent (insensible a mayúsculas con ILIKE)
        return $q->where(function($qq) use ($like) {
            $qq->where('title', 'ILIKE', $like)
               ->orWhereRaw("regexp_replace(coalesce(content,''), '<[^>]+>', ' ', 'g') ILIKE ?", [$like])
               ->orWhereRaw("regexp_replace(coalesce(conclusions,''), '<[^>]+>', ' ', 'g') ILIKE ?", [$like]);
        });
    }

    // Fallback genérico para otros motores (MySQL/SQLite)
    $like = '%'.mb_strtolower($term, 'UTF-8').'%';
    return $q->where(function($qq) use ($like) {
        $qq->whereRaw('LOWER(title) LIKE ?', [$like])
           ->orWhereRaw('LOWER(COALESCE(content, \'\')) LIKE ?', [$like])
           ->orWhereRaw('LOWER(COALESCE(conclusions, \'\')) LIKE ?', [$like]);
    });
}

    /* ===== Helpers de Plantillas ===== */

    public function applyTemplate(ProjectMinuteTemplate $tpl): self
    {
        $this->type          = $tpl->type;
        $this->content       = $tpl->content;
        $this->conclusions   = $tpl->conclusions;
        $this->from_template = true;
        $this->template_id   = $tpl->id;
        return $this;
    }
}
