<?php


namespace App\Livewire\Training;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Training;
use App\Models\TrainingLesson;

class Create extends Component
{
    use WithFileUploads;

    public string $title = '';
    public string $description = '';
    public $cover = null; // Livewire tmp file
    public array $visible_roles = []; // ['operador','admin',...]
    public int $maxCoverKb   = 8096;    // 8 MB
    public int $maxPdfKb     = 30480;   // 30 MB
    public int $maxVideoKb   = 404800;  // 
    public array $videoMimes = ['video/mp4','video/quicktime','video/x-msvideo','video/x-matroska'];

    /** @var array<int,array{title:string,description?:string,kind:string,source:string,file?:mixed,url?:string,position:int}> */
    public array $lessons = [];

    public function mount(): void
    {
        // Una lección por defecto
        $this->lessons = [[
            'title'       => '',
            'description' => '',
            'kind'        => 'video', // 'video' | 'pdf'
            'source'      => 'upload', // 'upload' | 'url' (solo video)
            'file'        => null,
            'url'         => '',
            'position'    => 1,
        ]];
    }

    public function addLesson(): void
    {
        $this->lessons[] = [
            'title'       => '',
            'description' => '',
            'kind'        => 'video',
            'source'      => 'upload',
            'file'        => null,
            'url'         => '',
            'position'    => count($this->lessons) + 1,
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'title'                 => 'título',
            'description'           => 'descripción',
            'cover'                 => 'portada',
            'visible_roles'         => 'roles visibles',
            'visible_roles.*'       => 'rol',
            'lessons'               => 'lecciones',
            'lessons.*.title'       => 'título de la lección',
            'lessons.*.kind'        => 'tipo de la lección',
            'lessons.*.description' => 'descripción de la lección',
            'lessons.*.source'      => 'origen del video',
            'lessons.*.file'        => 'archivo de video',
            'lessons.*.url'         => 'URL del video',
        ];
    }

public function messages(): array
    {
        $maxVideoMb = intdiv($this->maxVideoKb, 1024);
        $maxPdfMb   = intdiv($this->maxPdfKb,   1024);
        $maxCoverMb = intdiv($this->maxCoverKb, 1024);

        return [
            // Curso
            'title.required'      => 'El :attribute es obligatorio.',
            'title.max'           => 'El :attribute no puede superar :max caracteres.',
            'description.max'     => 'La :attribute no puede superar :max caracteres.',
            'cover.image'         => 'La :attribute debe ser una imagen válida.',
            'cover.max'           => "La :attribute no debe superar {$maxCoverMb} MB.",

            // Lecciones
            'lessons.required'            => 'Debes agregar al menos una lección.',
            'lessons.*.title.required'    => 'El :attribute es obligatorio.',
            'lessons.*.title.max'         => 'El :attribute no puede superar :max caracteres.',
            'lessons.*.kind.in'           => 'El :attribute debe ser "video" o "pdf".',
            'lessons.*.description.max'   => 'La :attribute no puede superar :max caracteres.',

            // PDF
            'lessons.*.file.required'     => 'Debes adjuntar un :attribute.',
            'lessons.*.file.mimes'        => "El :attribute debe ser un PDF.",
            'lessons.*.file.max'          => "El :attribute no debe superar {$maxPdfMb} MB.",

            // Video (upload)
            'lessons.*.file.mimetypes'    => 'El :attribute tiene un formato no permitido.',
            'lessons.*.file.uploaded'     => 'No se pudo subir el :attribute. '
                                            .'Posibles causas: el archivo supera el límite del servidor o la conexión se interrumpió.',
            // Video (url)
            'lessons.*.url.required'      => 'La :attribute es obligatoria cuando el origen es URL.',
            'lessons.*.url.url'           => 'La :attribute no es una URL válida.',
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
        foreach ($this->lessons as $idx => &$row) {
            $row['position'] = $idx + 1;
        }
        unset($row);
    }

    public function save()
    {
        $this->validate($this->rules(), $this->messages());

        $coverUrl = null;
        if ($this->cover) {
            $path = $this->cover->store('trainings/covers', 'public');
            $coverUrl = Storage::disk('public')->url($path);
        }

        return DB::transaction(function () use ($coverUrl) {
            $slug = Str::slug($this->title);

            // Aseguramos slug único
            $base = $slug;
            $n = 1;
            while (Training::where('slug', $slug)->exists()) {
                $slug = $base.'-'.(++$n);
            }

            $training = Training::create([
                'title'         => $this->title,
                'slug'          => $slug,
                'description'   => $this->description,
                'cover_url'     => $coverUrl,
                'visible_roles' => array_values($this->visible_roles ?? []),
                'created_by'    => Auth::id(),
            ]);

            // Guardar lecciones
            foreach ($this->lessons as $idx => $row) {
                $kind   = $row['kind'];           // 'video' | 'pdf'
                $source = $row['source'] ?? 'upload';
                $file   = $row['file'] ?? null;
                $url    = trim($row['url'] ?? '');
                $desc   = $row['description'] ?? '';

                $mediaPath = null;
                $mediaUrl  = null;

                if ($kind === 'pdf') {
                    // siempre upload
                    $mediaPath = $file?->store("trainings/lessons/{$training->id}/pdfs", 'public');
                } else { // video
                    if ($source === 'upload') {
                        $mediaPath = $file?->store("trainings/lessons/{$training->id}/videos", 'public');
                    } else {
                        $mediaUrl = $url;
                    }
                }

                TrainingLesson::create([
                    'training_id'      => $training->id,
                    'title'            => $row['title'],
                    'description'      => $desc,
                    'kind'             => $kind,
                    'source'           => $source,
                    'media_path'       => $mediaPath,
                    'media_url'        => $mediaUrl,
                    'duration_seconds' => null,
                    'position'         => $row['position'] ?? ($idx+1),
                    'created_by'       => Auth::id(),
                ]);
            }

            session()->flash('ok', 'Curso creado con sus lecciones.');
            return redirect()->route('trainings.index');
        });
    }

     protected function rules(): array
    {
        $rules = [
            'title'                 => ['required','string','max:180'],
            'description'           => ['nullable','string','max:5000'],
            'cover'                 => ['nullable','image','max:'.$this->maxCoverKb],
            'visible_roles'         => ['array'],
            'visible_roles.*'       => ['string','max:60'],

            'lessons'               => ['required','array','min:1'],
            'lessons.*.title'       => ['required','string','max:180'],
            'lessons.*.description' => ['nullable','string','max:5000'],
            'lessons.*.kind'        => ['required','in:video,pdf'],
            'lessons.*.source'      => ['required_if:lessons.*.kind,video','in:upload,url'],
            'lessons.*.file'        => ['nullable','file','mimetypes:'.implode(',',$this->videoMimes),'max:'.$this->maxVideoKb],
            'lessons.*.url'         => ['nullable','url','max:1000'],
        ];

        // Reglas condicionales por lección
        foreach ($this->lessons as $i => $row) {
            $kind   = $row['kind']   ?? 'video';
            $source = $row['source'] ?? 'upload';

            if ($kind === 'pdf') {
                $rules["lessons.$i.file"] = ['required','file','mimes:pdf','max:'.$this->maxPdfKb];
            } else {
                if ($source === 'upload') {
                    $rules["lessons.$i.file"] = ['required','file','mimetypes:'.implode(',',$this->videoMimes),'max:'.$this->maxVideoKb];
                } else {
                    $rules["lessons.$i.url"]  = ['required','url','max:1000'];
                }
            }
        }

        return $rules;
    }

   

    public function render()
    {
        // tu vista de create
        return view('livewire.training.create');
    }
}
