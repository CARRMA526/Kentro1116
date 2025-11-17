<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\project\ProjectTask;

class CalendarEvent extends Model
{
    protected $fillable = [
        'title','start_at','end_at','all_day','color',
        'status','priority','project_id','assignee_id',
        'source','task_id','milestone_id',
        'created_by_id','updated_by_id','updated_by_id',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at'   => 'datetime',
        'all_day'  => 'boolean',
    ];

    /* ------------ Scopes usados por el feed ------------ */
    public function scopeInRange($q, $start, $end)
    {
        $start = Carbon::parse($start);
        $end   = Carbon::parse($end);
        return $q->where('start_at', '<', $end)
                 ->where(function($w) use ($start) {
                     $w->whereNull('end_at')->orWhere('end_at', '>', $start);
                 });
    }
    public function scopeForProject($q, $id){ return $q->when($id, fn($qq)=>$qq->where('project_id',$id)); }
    public function scopeForAssignee($q, $id){ return $q->when($id, fn($qq)=>$qq->where('assignee_id',$id)); }
    public function scopeWithStatus($q, $st){ return $q->when($st, fn($qq)=>$qq->where('status',$st)); }
    public function scopeOfType($q, $type){ return $q->when($type, fn($qq)=>$qq->where('source',$type)); }

    /* ------------ Sincronización desde tareas ------------ */
    public static function upsertFromTask(ProjectTask $t): self
    {
        $start = self::taskStartAt($t);
        $end   = self::taskEndAt($t, $start);

        // Actor para created_by/updated_by
        $proj    = $t->project()->select('owner_id','project_lead_id')->first();
        $actorId = Auth::id() ?? $t->assignee_id ?? $proj?->project_lead_id ?? $proj?->owner_id;

        $payload = [
            'title'        => $t->title,
            'start_at'     => $start,
            'end_at'       => $end,
            'all_day'      => true,
            'color'        => self::colorByPriority($t->priority),
            'status'       => $t->status,
            'priority'     => $t->priority,
            'project_id'   => $t->project_id,
            'assignee_id'  => $t->assignee_id,
            'milestone_id' => $t->milestone_id,
            'source'       => 'task',
        ];

        return tap(static::firstOrNew(['source' => 'task', 'task_id' => $t->id]), function ($e) use ($payload, $actorId) {
            $e->fill($payload);
            if (! $e->exists) {
                $e->created_by_id = $actorId;
            }
            $e->updated_by_id = $actorId;
            $e->save();
        });
    }

    public static function deleteForTask(ProjectTask $t): void
    {
        static::where('source', 'task')->where('task_id', $t->id)->delete();
    }

    protected static function taskStartAt(ProjectTask $t): Carbon
    {
        if ($t->start_date) {
            return Carbon::parse($t->start_date)->startOfDay();
        }
        if ($t->due_date) {
            return Carbon::parse($t->due_date)->startOfDay();
        }
        if ($t->created_at) {
            return Carbon::parse($t->created_at)->startOfDay();
        }

        return now()->startOfDay();
    }

    protected static function taskEndAt(ProjectTask $t, Carbon $start): Carbon
    {
        if ($t->due_date) {
            return Carbon::parse($t->due_date)->addDay()->startOfDay();
        }
        if ($t->duration_days) {
            return $start->copy()->addDays((int) $t->duration_days)->addDay()->startOfDay();
        }

        return $start->copy()->addDay();
    }

    public static function colorByPriority(?string $p): ?string
    {
        return match($p){
            'Crítica' => '#ef4444',
            'Alta'    => '#f97316',
            'Media'   => '#0ea5e9',
            'Baja'    => '#22c55e',
            default   => null
        };
    }
}
