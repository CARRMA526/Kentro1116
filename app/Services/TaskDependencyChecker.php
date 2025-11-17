<?php

namespace App\Services;

use App\Models\project\ProjectTask;

class TaskDependencyChecker
{
    /**
     * Detecta si al asignar $newPredecessors a $taskId se crearían ciclos.
     * Retorna true si se detecta ciclo.
     */
    public static function wouldCreateCycle(int $taskId, array $newPredecessors): bool
    {
        // cargar todas las relaciones actuales de predecessors en memoria (solo ids)
        $tasks = ProjectTask::with('predecessors:id')->get()->keyBy('id');

        // construir mapa id => [predecessor_ids]
        $map = [];
        foreach ($tasks as $t) {
            $map[$t->id] = $t->predecessors->pluck('id')->toArray();
        }

        // reemplazar la entrada del taskId por los nuevos preds
        $map[$taskId] = array_values(array_unique(array_filter($newPredecessors, fn($id) => $id && $id != $taskId)));

        // DFS para detectar ciclo empezando desde taskId
        $visited = [];
        $stack = [];

        $hasCycle = function ($node) use (&$hasCycle, &$map, &$visited, &$stack) {
            if (!isset($map[$node])) return false;
            if (isset($stack[$node]) && $stack[$node]) return true;
            if (isset($visited[$node]) && $visited[$node]) return false;

            $visited[$node] = true;
            $stack[$node] = true;

            foreach ($map[$node] as $pred) {
                if ($hasCycle($pred)) return true;
            }

            $stack[$node] = false;
            return false;
        };

        return $hasCycle($taskId);
    }
}