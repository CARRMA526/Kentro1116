<?php

namespace App\Livewire\Training;

use App\Models\Training;
use App\Models\TrainingLesson;
use App\Models\TrainingLessonProgress;
use App\Models\TrainingComment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Player extends Component
{
    use WithPagination;

    public Training $training;
    public ?int $lessonId = null;          // lección actual
    public string $comment = '';

    public array $progressMap = [];        // [lesson_id => [completed=>bool, position=>int]]

    public function mount(Training $training): void
    {
        $this->training = $training;

        // Autorización por roles visibles
        $roles = (array)($training->visible_roles ?? []);
        $can = empty($roles)
            || Auth::user()->hasAnyRole($roles)
            || Auth::id() === $training->created_by
            || Auth::user()->hasAnyRole(['admin','root']);

        abort_unless($can, 403);

         $this->lessonId = $training->lessons()->orderBy('position')->value('id');

        $this->loadProgressMap();
    }

    protected function loadProgressMap(): void
    {
        $userId = Auth::id();
        $rows = TrainingLessonProgress::query()
            ->where('training_id', $this->training->id)
            ->where('user_id', $userId)
            ->get()
            ->keyBy('training_lesson_id');

        $this->progressMap = [];
        foreach ($this->training->lessons()->orderBy('position')->get(['id']) as $l) {
            $r = $rows->get($l->id);
            $this->progressMap[$l->id] = [
                'completed' => (bool)$r?->completed_at,
                'position'  => (int)($r?->last_position_seconds ?? 0),
                'duration'  => (int)($r?->duration_seconds ?? 0),
            ];
        }
    }

    public function getPercentProperty(): int
    {
        $total = $this->training->lessons()->count();
        if (!$total) return 0;

        $done = TrainingLessonProgress::query()
            ->where('training_id',$this->training->id)
            ->where('user_id',Auth::id())
            ->whereNotNull('completed_at')
            ->count();

        return (int) round($done * 100 / $total);
    }

    public function goToLesson(int $id): void
    {
        $this->lessonId = $id;
        $this->resetPage();
    }

    /** Marcado por PDF o botón “Marcar como completado” */
    public function markCompleted(int $lessonId): void
    {
        $lesson = $this->training->lessons()->findOrFail($lessonId);

        TrainingLessonProgress::updateOrCreate(
            ['training_id'=>$this->training->id,'training_lesson_id'=>$lesson->id,'user_id'=>Auth::id()],
            [
                'completed_at' => now(),
                'last_position_seconds' => $lesson->duration_seconds ?? 0,
            ]
        );

        $this->loadProgressMap();
    }

    /**
     * Actualiza progreso de video (lo llamaremos desde Alpine cada pocos segundos).
     * @param int $lessonId
     * @param float|int $position segundos vistos
     * @param float|int $duration duración total
     * @param bool $ended si terminó el video
     */
    public function updateVideoProgress(int $lessonId, $position, $duration, bool $ended = false): void
{
    // Normaliza
    $pos = max(0, (int) round($position));
    $dur = max(0, (int) round($duration));

    // Busca el registro existente o crea uno nuevo
    $row = TrainingLessonProgress::firstOrNew(
        ['training_id' => $this->training->id, 'training_lesson_id' => $lessonId, 'user_id' => Auth::id()]
    );

    // Actualiza los valores de forma condicional
    $row->last_position_seconds = $pos;
    $row->duration_seconds = $dur;

    // Asegura que first_viewed_at solo se establezca una vez
    if (is_null($row->first_viewed_at)) {
        $row->first_viewed_at = now();
    }
    $row->last_viewed_at = now();

    // Actualiza seconds_watched solo si el nuevo valor es mayor que el actual
    $row->seconds_watched = max($row->seconds_watched ?? 0, $pos);

    // Guarda los cambios
    $row->save();

    // Completa al 90% o al terminar
    if ($dur > 0 && ($ended || $pos >= (int) floor($dur * 0.9))) {
        if (is_null($row->completed_at)) {
            $row->completed_at = now();
            $row->save();
        }
    }

    $this->loadProgressMap();
}

    public function postComment(): void
    {
        $this->validate([
            'comment' => ['required','string','max:2000'],
        ], [
            'comment.required' => 'Escribe un comentario.',
            'comment.max'      => 'El comentario no puede superar :max caracteres.',
        ], [
            'comment' => 'comentario',
        ]);

        TrainingComment::create([
            'training_id' => $this->training->id,
            'user_id'     => Auth::id(),
            'body'        => trim($this->comment),
        ]);

        $this->reset('comment');
        $this->resetPage();
    }

    public function render()
    {
        $lessons   = $this->training->lessons()->orderBy('position')->get();
        $current   = $lessons->firstWhere('id',$this->lessonId) ?? $lessons->first();
        $comments  = $this->training->comments()->with('user')->latest()->paginate(10);

        return view('livewire.training.player', [
            'lessons'     => $lessons,
            'current'     => $current,
            'comments'    => $comments,
        ]);
    }
}