<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\project\ProjectTask;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name','description','slug','code',
        'owner_id','project_lead_id','project_type_id',
        'status','priority',
        'starts_at','ends_at',
        'complexity_pct','team_experience',
        'uncertainty_level','complexity_level','regulatory_pressure','integration_pressure',
        'progress_pct','is_active',
    ];

    protected $casts = [
        'starts_at'      => 'date',
        'ends_at'        => 'date',
        'is_active'      => 'boolean',
        'progress_pct'   => 'integer',
        'complexity_pct' => 'integer',
    ];

    // Valores de catálogo (alineados a tus migraciones en español)
    public const STATUSES   = ['Creado','Planificado','En Progreso','En Pausa','Cerrado','Cancelado'];
    public const PRIORITIES = ['Baja','Media','Alta','Crítica'];
    public const LEVELS     = ['Ninguna','Baja','Media','Alta','Crítica'];
    public const EXPERIENCE = ['Ninguna','Baja','Media','Alta','Experto'];

    protected static function booted(): void
    {
        static::creating(function (Project $p) {
            // Defaults suaves si vienen nulos
            $p->status   = $p->status   ?: 'Creado';
            $p->priority = $p->priority ?: 'Baja';

            // Slug único
            if (empty($p->slug)) {
                $p->slug = static::uniqueSlug($p->name);
            }

            // Código único: YYYYMMDD-slug[-n]
            if (empty($p->code)) {
                $p->code = static::uniqueCodeFromName($p->name, $p->created_at ?? now());
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $n    = 1;
        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }
        return $slug;
    }

    public static function uniqueCodeFromName(string $name, $date): string
    {
        $date = \Illuminate\Support\Carbon::parse($date)->format('Ymd');
        $base = $date.'-'.Str::slug($name);
        $code = $base;
        $n    = 1;
        while (static::withTrashed()->where('code', $code)->exists()) {
            $code = "{$base}-{$n}";
            $n++;
        }
        return $code;
    }

    public function scopeVisibleTo($q, User $user)
{
    if ($user->hasRole('root')) {
        return $q; // root ve todo
    }

    return $q->where(function ($qq) use ($user) {
        $qq->where('owner_id', $user->id)                 // creador
           ->orWhere('project_lead_id', $user->id)        // líder del proyecto
           ->orWhereHas('members', function ($m) use ($user) { // miembro del equipo
               $m->where('user_id', $user->id);
           });
    });
}

    // -------- Relaciones
    public function type()         { return $this->belongsTo(ProjectType::class, 'project_type_id'); }
    public function owner()        { return $this->belongsTo(User::class, 'owner_id'); }
    public function projectLead()  { return $this->belongsTo(User::class, 'project_lead_id'); }
    public function milestones()   { return $this->hasMany(ProjectMilestone::class, 'project_id'); }
    public function members()      { return $this->hasMany(ProjectMember::class, 'project_id'); }
    public function users()        { return $this->belongsToMany(User::class, 'project_members')
                                                ->withPivot('role')->withTimestamps(); }
    public function tasks()        { return $this->hasMany(ProjectTask::class, 'project_id'); }

    // -------- Scopes útiles para el índice (cards)
    public function scopeActive($q)        { return $q->where('is_active', true); }
    public function scopeSearch($q, ?string $term)
    {
        if (!$term) return $q;
        return $q->where(function($qq) use ($term) {
            $qq->where('name','like',"%{$term}%")
               ->orWhere('code','like',"%{$term}%")
               ->orWhere('description','like',"%{$term}%");
        });
    }
    public function scopeFilter($q, array $f)
    {
        return $q
            ->when($f['status']   ?? null, fn($qq,$v)=>$qq->where('status',$v))
            ->when($f['priority'] ?? null, fn($qq,$v)=>$qq->where('priority',$v))
            ->when($f['type_id']  ?? null, fn($qq,$v)=>$qq->where('project_type_id',$v))
            ->when($f['lead_id']  ?? null, fn($qq,$v)=>$qq->where('project_lead_id',$v));
    }
    public function scopeCardList($q)
    {
        // Optimiza el listado para las cards
        return $q->with(['owner:id,name','projectLead:id,name','type:id,name'])
                 ->withAvg('tasks as tasks_avg_progress_pct', 'progress_pct')
                 ->select([
                     'id','name','description','slug','code',
                     'owner_id','project_lead_id','project_type_id',
                     'status','priority','progress_pct',
                     'created_at'
                 ]);
    }

    // Para URLs limpias tipo /proyectos/{slug}
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // Cálculo rápido (opcional) del % por hitos ponderados
    public function recomputeProgressFromMilestones(): int
    {
        $items = $this->milestones()->get(['status','weight_pct']);
        if ($items->isEmpty()) return 0;

        $total = max(1, $items->sum('weight_pct') ?: $items->count());
        $done  = $items->filter(fn($m)=>in_array($m->status,['Completado']))->sum('weight_pct');

        $pct = $items->sum('weight_pct') ? intval(round(($done / $total) * 100)) 
                                         : intval(round(($items->where('status','Completado')->count() / $items->count()) * 100));
        $this->progress_pct = $pct;
        $this->save();

        return $pct;
    }
}
