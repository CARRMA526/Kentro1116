<?php

namespace App\Jobs;

use App\Models\project\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Carbon;

class PredictProjectDelayRisk implements ShouldQueue
{
    use Dispatchable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Project::query()
            ->with(['tasks:id,project_id,status,due_date,progress_pct,completed_at,start_date'])
            ->chunkById(100, function (Collection $projects) {
                foreach ($projects as $project) {
                    $risk = $this->calculateRiskScore($project);

                    // TODO: guardar o notificar el riesgo detectado. Ej:
                    // Log::info("Riesgo {$risk['level']} ({$risk['score']}%) para proyecto {$project->id}");
                }
            });
    }

    protected function calculateRiskScore(Project $project): array
    {
        $tasks = $project->tasks ?? collect();
        if ($tasks->isEmpty()) {
            return ['level' => 'bajo', 'score' => 0];
        }

        $totalTasks = max(1, $tasks->count());
        $delayedStatuses = ['Retrasada', 'Cancelada'];

        $delayedTasks = $tasks->filter(function ($task) use ($delayedStatuses) {
            if (! $task->due_date || (int) $task->progress_pct === 100) {
                return false;
            }
            $isDelayedByStatus = in_array($task->status, $delayedStatuses, true);
            $isDelayedByDate   = Carbon::parse($task->due_date)->endOfDay()->isPast();
            return $isDelayedByStatus || $isDelayedByDate;
        });

        $pctDelayed = ($delayedTasks->count() / $totalTasks) * 100;

        $averageDelay = $delayedTasks->avg(function ($task) {
            $due = Carbon::parse($task->due_date)->endOfDay();
            $ref = $task->completed_at ? Carbon::parse($task->completed_at) : Carbon::now();
            return max(0, $ref->diffInDays($due, false));
        }) ?? 0;

        // Carga estimada: promedio de progreso. Mientras más bajo, más carga pendiente.
        $avgProgress = $tasks->avg(function ($task) {
            return (int) $task->progress_pct;
        }) ?? 0;
        $pendingLoad = max(0, 100 - $avgProgress);

        // Score simple: pondera retrasos, variación y carga.
        $score = min(100, round(
            ($pctDelayed * 0.5) +
            ($averageDelay * 2) +
            ($pendingLoad * 0.2)
        ));

        $level = match (true) {
            $score >= 70 => 'alto',
            $score >= 40 => 'medio',
            default      => 'bajo',
        };

        return ['level' => $level, 'score' => $score];
    }
}
