<?php

namespace App\Livewire\Training;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Training;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\TrainingLessonProgress;

class Index extends Component
{
    use WithPagination;

    public string $q = '';
    public ?int $confirmDeleteId = null;

    public function render()
{
    $user   = Auth::user();
    $userId = $user?->id;
    $roles  = $user?->roles?->pluck('name')->all() ?? []; // ['root','operador', ...]

    $trainings = Training::query()
        // Búsqueda insensible a mayúsculas en título o descripción
        ->when($this->q !== '', function ($w) {
            $q = mb_strtolower($this->q, 'UTF-8');
            $w->where(function ($s) use ($q) {
                $s->whereRaw('LOWER(title) LIKE ?', ["%{$q}%"])
                  ->orWhereRaw('LOWER(description) LIKE ?', ["%{$q}%"]);
            });
        })
        // Visibilidad: públicos, por rol del usuario o creados por él
        ->when(! ($user && ($user->hasRole('root') || $user->hasRole('proyectos')) || $user->hasRole('proyectos_ti') ), function ($q) use ($roles, $userId) {
            $q->where(function ($w) use ($roles, $userId) {
                // Públicos (null o [])
                $w->whereRaw('COALESCE(jsonb_array_length(visible_roles::jsonb), 0) = 0');

                // Cualquiera de los roles del usuario
                foreach ($roles as $r) {
                    $w->orWhereJsonContains('visible_roles', $r);
                }

                // Siempre puede ver lo que creó
                if ($userId) {
                    $w->orWhere('created_by', $userId);
                }
            });
        })
        ->orderByDesc('created_at')
        ->paginate(12);

    // <<< progreso por curso para el usuario autenticado >>>
    $progress = $this->attachProgressTo($trainings);

    return view('livewire.training.index', [
        'trainings' => $trainings,
        'progress'  => $progress,
    ]);
}

    protected function attachProgressTo($paginatedOrCollection): array
{
    $userId = auth()->id();

    // Normaliza a colección
    if ($paginatedOrCollection instanceof \Illuminate\Contracts\Pagination\Paginator) {
        $collection = $paginatedOrCollection->getCollection();
    } elseif ($paginatedOrCollection instanceof \Illuminate\Support\Collection) {
        $collection = $paginatedOrCollection;
    } else {
        $collection = collect($paginatedOrCollection);
    }

    $ids = $collection->pluck('id');
    if ($ids->isEmpty()) {
        return [];
    }

    // Lecciones completadas por training
    $doneByTraining = TrainingLessonProgress::query()
        ->selectRaw('training_id, COUNT(*) FILTER (WHERE completed_at IS NOT NULL) AS done')
        ->whereIn('training_id', $ids)
        ->where('user_id', $userId)
        ->groupBy('training_id')
        ->pluck('done', 'training_id');

    // Total de lecciones por training
    $totals = \App\Models\TrainingLesson::query()
        ->selectRaw('training_id, COUNT(*) AS total')
        ->whereIn('training_id', $ids)
        ->groupBy('training_id')
        ->pluck('total', 'training_id');

    // % de avance por training
    $progress = [];
    foreach ($ids as $tid) {
        $t = (int) ($totals[$tid] ?? 0);
        $d = (int) ($doneByTraining[$tid] ?? 0);
        $progress[$tid] = $t > 0 ? (int) round($d * 100 / $t) : 0;
    }

    return $progress;
}

public function updatedQ()
{
    $this->resetPage();
}


    public function confirmDelete(int $id): void
{
    // Si usas autorización por roles, ya estás detrás de @role en la vista.
    $this->confirmDeleteId = $id;
}

public function cancelDelete(): void
{
    $this->confirmDeleteId = null;
}

public function deleteTraining(): void
{
    if (!$this->confirmDeleteId) return;

    $training = Training::with('lessons')->findOrFail($this->confirmDeleteId);

    // Autorización mínima: dueño o roles
    if (!auth()->user()->hasAnyRole(['proyectos','admin','root']) && $training->created_by !== auth()->id()) {
        abort(403);
    }

    DB::transaction(function () use ($training) {
        // Borrar portada si está en tu disco 'public'
        if ($training->cover_url) {
            $publicBase = Storage::disk('public')->url('');
            $rel = Str::after($training->cover_url, $publicBase); // ej: trainings/covers/xxx.jpg
            if ($rel && !Str::contains($rel, ['http://','https://'])) {
                Storage::disk('public')->delete($rel);
            }
        }

        // Borrar archivos de lecciones
        foreach ($training->lessons as $lesson) {
            if ($lesson->media_path) {
                Storage::disk('public')->delete($lesson->media_path);
            }
        }
        Storage::disk('public')->deleteDirectory("trainings/lessons/{$training->id}");

        // Borrar registros
        $training->lessons()->delete();
        $training->delete();
    });

    $this->confirmDeleteId = null;
    session()->flash('ok', 'Curso eliminado correctamente.');
    // refresca la lista
    $this->resetPage(); // si usas WithPagination
}
}
