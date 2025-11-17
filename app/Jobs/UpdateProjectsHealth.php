<?php

namespace App\Jobs;

use App\Models\project\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class UpdateProjectsHealth implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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
            ->with(['tasks:id,project_id,progress_pct,status,due_date,created_at,completed_at,start_date'])
            ->chunkById(100, function ($projects) {
                foreach ($projects as $project) {
                    DB::transaction(function () use ($project) {
                        $this->updateProgress($project);
                        $this->processDeadlines($project);
                        $this->processEarlyFinishes($project);
                    });
                }
            });
    }

    protected function updateProgress(Project $project): void
    {
        $tasks = $project->tasks ?? collect();
        if ($tasks->isEmpty()) {
            $project->update(['progress_pct' => 0]);
            return;
        }

        $avg = (int) round($tasks->avg('progress_pct') ?? 0);
        $project->update(['progress_pct' => max(0, min(100, $avg))]);
    }

    protected function processDeadlines(Project $project): void
    {
        $now = Carbon::now();

        foreach ($project->tasks as $task) {
            if (! $task->start_date || ! $task->due_date || (int) $task->progress_pct === 100) {
                continue;
            }

            $start = Carbon::parse($task->start_date)->startOfDay();
            $end   = Carbon::parse($task->due_date)->endOfDay();
            $total = max(1, $start->diffInSeconds($end));
            $remaining = max(0, $now->diffInSeconds($end, false));
            $remainingPct = ($remaining / $total) * 100;

            if ($remainingPct <= 10) {
                // TODO: alerta crítica (<10% del tiempo disponible)
            } elseif ($remainingPct <= 30) {
                // TODO: alerta preventiva (<30% del tiempo disponible)
            }
        }
    }

    protected function processEarlyFinishes(Project $project): void
    {
        foreach ($project->tasks as $task) {
            if (! $task->completed_at || ! $task->due_date) {
                continue;
            }

            $completed = Carbon::parse($task->completed_at);
            $due       = Carbon::parse($task->due_date)->endOfDay();

            if ($completed->lt($due)) {
                $leadDays = $completed->diffInDays($due, false);
                // TODO: notificar tiempo ganado ($leadDays)
            }
        }
    }
}
