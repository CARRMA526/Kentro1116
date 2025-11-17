<?php

namespace App\Livewire\Training;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Training;
use App\Models\TrainingLesson;

class Edit extends Component
{
    use WithFileUploads;

    public Training $training;

    public string $title = '';
    public string $description = '';
    public $cover = null; // nueva portada opcional
    public array $visible_roles = [];

    /** @var array<int,array> */
    public array $lessons = [];

    public function mount(Training $training): void
    {
        $this->training = $training;

        // autorización mínima
        if (!auth()->user()->hasAnyRole(['proyectos','admin','root']) && $training->created_by !== auth()->id()) {
            abort(403);
        }

        $this->title         = $training->title;
        $this->description   = $training->description ?? '';
        $this->visible_roles = $training->visible_roles ?? [];

        $this->lessons = $training->lessons()
            ->orderBy('position')
            ->get()
            ->map(function ($l) {
                return [
                    'id'          => $l->id,
                    'title'       => $l->title,
                    'description' => $l->description ?? '',
                    'kind'        => $l->kind,          // video|pdf
                    'source'      => $l->source ?? 'upload', // upload|url
                    'file'        => null,              // nuevo archivo (opcional)
                    'url'         => $l->media_url ?? '',
                    'position'    => $l->position,
                    'media_path'  => $l->media_path,    // para borrar si se reemplaza
                ];
            })
            ->toArray();

        if (empty($this->lessons)) {
            $this->lessons = [[
                'title' => '', 'description' => '', 'kind' => 'video', 'source' => 'upload',
                'file' => null, 'url' => '', 'position' => 1
            ]];
        }
    }

    // Puedes copiar tus validationAttributes() y messages() de Create

    protected function rules(): array
    {
        $rules = [
            'title'                 => ['required','string','max:180'],
            'description'           => ['nullable','string','max:5000'],
            'cover'                 => ['nullable','image','max:4096'],
            'visible_roles'         => ['array'],
            'visible_roles.*'       => ['string','max:60'],

            'lessons'               => ['required','array','min:1'],
            'lessons.*.title'       => ['required','string','max:180'],
            'lessons.*.description' => ['nullable','string','max:5000'],
            'lessons.*.kind'        => ['required','in:video,pdf'],
            'lessons.*.source'      => ['required_if:lessons.*.kind,video','in:upload,url'],
            'lessons.*.file'        => ['nullable','file','mimetypes:video/mp4,video/quicktime,video/x-msvideo,video/x-matroska,application/pdf','max:404800'],
            'lessons.*.url'         => ['nullable','url','max:1000'],
            'lessons.*.position'    => ['nullable','integer','min:1'],
        ];

        // Reglas por lección (requerir archivo si PDF o si video subido)
        foreach ($this->lessons as $i => $row) {
            $kind   = $row['kind'] ?? 'video';
            $source = $row['source'] ?? 'upload';

            if ($kind === 'pdf') {
                // si no existe media previa, exige archivo
                if (empty($row['id']) || empty($row['media_path'])) {
                    $rules["lessons.$i.file"] = ['required','file','mimes:pdf','max:20480'];
                }
            } else {
                if ($source === 'upload') {
                    if (empty($row['id']) || empty($row['media_path'])) {
                        $rules["lessons.$i.file"] = ['required','file','mimetypes:video/mp4,video/quicktime,video/x-msvideo,video/x-matroska','max:404800'];
                    }
                } else {
                    if (empty($row['id']) || empty($row['url'])) {
                        $rules["lessons.$i.url"] = ['required','url','max:1000'];
                    }
                }
            }
        }

        return $rules;
    }

    public function addLesson(): void
    {
        $this->lessons[] = [
            'title' => '', 'description' => '', 'kind' => 'video', 'source' => 'upload',
            'file' => null, 'url' => '', 'position' => count($this->lessons) + 1
        ];
    }

    public function removeLesson(int $i): void
    {
        unset($this->lessons[$i]);
        $this->lessons = array_values($this->lessons);
        $this->reindexPositions();
    }

    public function moveUp(int $i): void
    {
        if ($i <= 0) return;
        [$this->lessons[$i-1], $this->lessons[$i]] = [$this->lessons[$i], $this->lessons[$i-1]];
        $this->reindexPositions();
    }

    public function moveDown(int $i): void
    {
        if ($i >= count($this->lessons)-1) return;
        [$this->lessons[$i+1], $this->lessons[$i]] = [$this->lessons[$i], $this->lessons[$i+1]];
        $this->reindexPositions();
    }

    protected function reindexPositions(): void
    {
        foreach ($this->lessons as $idx => &$row) $row['position'] = $idx + 1;
        unset($row);
    }

    public function save()
    {
        $this->validate();

        // portada nueva opcional
        $coverUrl = $this->training->cover_url;
        if ($this->cover) {
            // borrar anterior si era local
            if ($coverUrl) {
                $publicBase = Storage::disk('public')->url('');
                $rel = Str::after($coverUrl, $publicBase);
                if ($rel && !Str::contains($rel, ['http://','https://'])) {
                    Storage::disk('public')->delete($rel);
                }
            }
            $path = $this->cover->store('trainings/covers', 'public');
            $coverUrl = Storage::disk('public')->url($path);
        }

        DB::transaction(function () use ($coverUrl) {
            $this->training->update([
                'title'         => $this->title,
                'description'   => $this->description,
                'cover_url'     => $coverUrl,
                'visible_roles' => array_values($this->visible_roles ?? []),
            ]);

            $keepIds = [];

            foreach ($this->lessons as $idx => $row) {
                $id     = $row['id'] ?? null;
                $kind   = $row['kind'];
                $source = $row['source'] ?? 'upload';
                $file   = $row['file'] ?? null;

                $data = [
                    'title'       => $row['title'],
                    'description' => $row['description'] ?? '',
                    'kind'        => $kind,
                    'source'      => $source,
                    'position'    => $row['position'] ?? ($idx+1),
                    'created_by'  => $this->training->created_by,
                ];

                if ($kind === 'pdf') {
                    if ($file) {
                        // reemplazo
                        if (!empty($row['media_path'])) {
                            Storage::disk('public')->delete($row['media_path']);
                        }
                        $data['media_path'] = $file->store("trainings/lessons/{$this->training->id}/pdfs",'public');
                        $data['media_url']  = null;
                    }
                } else { // video
                    if ($source === 'upload') {
                        if ($file) {
                            if (!empty($row['media_path'])) {
                                Storage::disk('public')->delete($row['media_path']);
                            }
                            $data['media_path'] = $file->store("trainings/lessons/{$this->training->id}/videos",'public');
                            $data['media_url']  = null;
                        }
                    } else {
                        $data['media_url'] = trim($row['url'] ?? '');
                        // si cambiamos a URL, eliminamos archivo previo
                        if (!empty($row['media_path'])) {
                            Storage::disk('public')->delete($row['media_path']);
                            $data['media_path'] = null;
                        }
                    }
                }

                if ($id) {
                    $lesson = TrainingLesson::findOrFail($id);
                    $lesson->update($data);
                } else {
                    $lesson = $this->training->lessons()->create($data);
                }

                $keepIds[] = $lesson->id;
            }

            // elimina lecciones que no estén en el formulario
            $this->training->lessons()
                ->whereNotIn('id', $keepIds)
                ->get()
                ->each(function ($lesson) {
                    if ($lesson->media_path) Storage::disk('public')->delete($lesson->media_path);
                    $lesson->delete();
                });
        });

        session()->flash('ok', 'Curso actualizado correctamente.');
        return redirect()->route('trainings.index');
    }

    public function render()
    {
        return view('livewire.training.edit');
    }
}
