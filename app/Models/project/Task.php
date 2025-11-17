<?php

namespace App\Models\project;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        // 'user_id', // seguridad: no permitir inyección del dueño por mass-assignment
        'title',
        'description',
        'date',
        'status',      // 'todo' | 'doing' | 'done'
        'due_date',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'date'     => 'date',
            'due_date' => 'date',
            'position' => 'integer',
        ];
    }

    /** Zona horaria de la app (para cálculos por defecto) */
    public static function tz(): string
    {
        return config('app.timezone', 'America/Santiago');
    }

    /** Hoy - 7 días (YYYY-mm-dd) */
    public static function defaultFrom(): string
    {
        return Carbon::now(static::tz())->startOfDay()->subDays(7)->toDateString();
    }

    /** Hoy + 7 días (YYYY-mm-dd) */
    public static function defaultTo(): string
    {
        return Carbon::now(static::tz())->startOfDay()->addDays(7)->toDateString();
    }

    /**
     * Global scope: sólo tareas del usuario autenticado.
     * Además, al crear se asigna automáticamente el user_id.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('owned', function (Builder $builder) {
            if (Auth::check()) {
                $builder->where($builder->qualifyColumn('user_id'), Auth::id());
            } else {
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function (Task $task) {
            if (Auth::check()) {
                $task->user_id = Auth::id();
            }
        });
    }

    public function mount(): void
{
    if (blank($this->date_from)) $this->date_from = \App\Models\project\Task::defaultFrom();
    if (blank($this->date_to))   $this->date_to   = \App\Models\project\Task::defaultTo();
    $this->loadColumns();
}

protected function loadColumns(): void
{
    $rows = \App\Models\project\Task::query()
        ->search($this->search)
        ->betweenDates($this->date_from, $this->date_to)   // ← clave
        ->orderBy('position')
        ->orderBy('id')
        ->get();

    $this->columns['todo']  = $rows->where('status','todo')->values();
    $this->columns['doing'] = $rows->where('status','doing')->values();
    $this->columns['done']  = $rows->where('status','done')->values();
}

    /* ---------- Scopes útiles ---------- */

    /** Tareas del usuario (si desactivas el global scope) */
    public function scopeOwned(Builder $q, int $userId): Builder
    {
        return $q->withoutGlobalScope('owned')
                 ->where($q->qualifyColumn('user_id'), $userId);
    }

    /** Buscar por título/descripcion (case-insensitive) */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (!filled($term)) return $q;

        $s = mb_strtolower($term);
        return $q->where(function (Builder $qq) use ($s) {
            $qq->whereRaw('LOWER(title) like ?', ["%{$s}%"])
               ->orWhereRaw('LOWER(description) like ?', ["%{$s}%"]);
        });
    }

    /**
     * Filtrar por rango en `date` con defaults robustos:
     * - Ambos provistos  -> [$from, $to] (si vienen al revés, se corrige)
     * - Solo from        -> [$from, from+7d]
     * - Solo to          -> [to-7d, $to]
     * - Ninguno          -> [hoy-7d, hoy+7d]
     * Acepta '' como null y califica la columna para evitar conflictos en joins.
     */
    public function scopeBetweenDates(Builder $q, ?string $from, ?string $to): Builder
    {
        $col = $q->qualifyColumn('date');

        $from = is_string($from) ? trim($from) : $from;
        $to   = is_string($to)   ? trim($to)   : $to;

        if ($from === '') $from = null;
        if ($to === '')   $to   = null;

        // Ninguno => default ±7d
        if (!$from && !$to) {
            $from = static::defaultFrom();
            $to   = static::defaultTo();
            return $q->whereBetween($col, [$from, $to]);
        }

        // Solo from
        if ($from && !$to) {
            $to = Carbon::parse($from, static::tz())->copy()->addDays(7)->toDateString();
            return $q->whereBetween($col, [$from, $to]);
        }

        // Solo to
        if (!$from && $to) {
            $from = Carbon::parse($to, static::tz())->copy()->subDays(7)->toDateString();
            return $q->whereBetween($col, [$from, $to]);
        }

        // Ambos: corregir si están invertidos
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return $q->whereBetween($col, [$from, $to]);
    }

    /** Quitar el scope global owned (para admins, etc.) */
    public function scopeWithoutOwned(Builder $q): Builder
    {
        return $q->withoutGlobalScope('owned');
    }
}
