<?php

namespace App\Livewire\Admin;

use App\Models\Faq;
use App\Models\IncidentFlow;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Faqs extends Component
{
    use WithPagination, WithFileUploads;

    // Filtros / tabla
    public string $search = '';
    public int $perPage = 10;
    public ?int $flow_id = null;
    public ?int $warehouse_id = null;

    // Modales
    public bool $modalOpen = false; // crear/editar
    public bool $viewOpen  = false; // ver detalle

    // Formulario (crear/editar)
    public ?int $editingId = null;
    public string $question = '';
    public string $answer   = '';
    public ?int $form_flow_id = null;
    public ?int $form_warehouse_id = null;

    /** @var array<int,\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $qImages = []; // nuevas imágenes de pregunta (max 3)

    /** @var array<int,\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $aImages = []; // nuevas imágenes de respuesta (max 3)
    public $docFile;
    // Selects
    public array $flows = [];
    public array $warehouses = [];
    public array $allowedWarehouseIds = [];

    // Vista detalle + comentarios (JSON)
    public ?int $viewId = null;
    public string $newComment = '';

    protected $queryString = [
        'search'       => ['except' => ''],
        'perPage'      => ['except' => 10],
        'flow_id'      => ['except' => null],
        'warehouse_id' => ['except' => null],
        'page'         => ['except' => 1],
    ];

    public function mount(): void
    {
         $this->flows = IncidentFlow::orderBy('name')->get(['id', 'name'])->toArray();

    $me = Auth::user();

    if ($me && $me->hasRole('consultor_externo')) {
        // Almacenes de su empresa (pivot company_warehouse)
        $rows = $me->company
            ? $me->company->warehouses()->orderBy('warehouses.name')->get(['warehouses.id','warehouses.name'])
            : collect();

        $this->warehouses = $rows->map(fn($w) => ['id' => (int)$w->id, 'name' => $w->name])->all();
        $this->allowedWarehouseIds = array_map('intval', array_column($this->warehouses, 'id'));
    } else {
        // Resto de roles: todos los almacenes
        $rows = Warehouse::orderBy('name')->get(['id','name']);
        $this->warehouses = $rows->map(fn($w) => ['id' => (int)$w->id, 'name' => $w->name])->all();
        $this->allowedWarehouseIds = array_map('intval', array_column($this->warehouses, 'id'));
    }
    }

    public function rules(): array
    {
        return [
        'question'          => ['required','string','max:250'],
        'answer'            => ['required','string'],
        'form_flow_id'      => ['nullable','exists:incident_flows,id'],

        'form_warehouse_id' => ['nullable','exists:warehouses,id'],

        // OPCIONALES. Hasta 3 imágenes por grupo, cada una <= 10MB
        'qImages'           => ['nullable','array','max:3'],
        'qImages.*'         => ['nullable','image','mimes:jpg,jpeg,png,webp,gif','max:10240'],
        'aImages'           => ['nullable','array','max:3'],
        'aImages.*'         => ['nullable','image','mimes:jpg,jpeg,png,webp,gif','max:10240'],

        // Documento opcional <= 20MB
        'docFile'           => ['nullable','file','mimes:pdf,doc,docx,xls,xlsx,txt','max:20480'],
    ];
    }

    // Reset de paginación cuando cambian filtros
    public function updatingSearch() { $this->resetPage(); }
    public function updatingPerPage() { $this->resetPage(); }
    public function updatedFlowId()   { $this->resetPage(); }

    public function updatedWarehouseId(): void
{
    $this->resetPage();
    if ($this->warehouse_id !== null && !in_array((int)$this->warehouse_id, $this->allowedWarehouseIds, true)) {
        $this->warehouse_id = null;
    }
}


    protected function messages()
{
    return [
        'qImages.max'            => 'Puedes subir como máximo 3 imágenes para la pregunta.',
        'qImages.*.image'        => 'Cada archivo de la pregunta debe ser una imagen (JPG, PNG, WEBP o GIF).',
        'qImages.*.mimes'        => 'Formato no permitido en las imágenes de la pregunta.',
        'qImages.*.max'          => 'Cada imagen de la pregunta no debe superar 10 MB.',

        'aImages.max'            => 'Puedes subir como máximo 3 imágenes para la respuesta.',
        'aImages.*.image'        => 'Cada archivo de la respuesta debe ser una imagen (JPG, PNG, WEBP o GIF).',
        'aImages.*.mimes'        => 'Formato no permitido en las imágenes de la respuesta.',
        'aImages.*.max'          => 'Cada imagen de la respuesta no debe superar 10 MB.',

        'docFile.mimes'          => 'El documento debe ser PDF, DOC(X), XLS(X) o TXT.',
        'docFile.max'            => 'El documento no debe superar 20 MB.',
    ];
}


protected function attributes()
{
    // (opcional) nombres “bonitos” de atributos en errores genéricos
    return [
        'question'          => 'pregunta',
        'answer'            => 'respuesta',
        'form_flow_id'      => 'proceso',
        'form_warehouse_id' => 'almacén',
        'qImages'           => 'imágenes de la pregunta',
        'aImages'           => 'imágenes de la respuesta',
        'docFile'           => 'documento',
    ];
}
    public function getRowsProperty()
{
    $me = Auth::user();

    $q = Faq::query()
        ->with(['process:id,name', 'warehouse:id,name', 'author:id,name'])
        ->when($this->search, function ($q) {
            $s = '%'.strtolower($this->search).'%';
            $q->where(function ($w) use ($s) {
                $w->whereRaw('LOWER(question) like ?', [$s])
                  ->orWhereRaw('LOWER(answer) like ?',   [$s]);
            });
        })
        ->when($this->flow_id, fn($q) => $q->where('incident_flow_id', $this->flow_id))
        ->when($this->warehouse_id, fn($q) => $q->where('warehouse_id', $this->warehouse_id))
        ->where('is_active', true);

    if ($me && $me->hasRole('consultor_externo')) {
        // Solo FAQs de sus almacenes (excluyendo NULL)
        if (!empty($this->allowedWarehouseIds)) {
            $q->whereIn('warehouse_id', $this->allowedWarehouseIds);
        } else {
            // sin almacenes asociados → no muestra nada
            $q->whereRaw('1=0');
        }
    }

    return $q->latest()->paginate($this->perPage);
}

    public function openCreate(): void
    {
        $this->resetForm();
        $this->modalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $faq = Faq::findOrFail($id);

        $this->editingId        = $faq->id;
        $this->question         = $faq->question;
        $this->answer           = $faq->answer;
        $this->form_flow_id     = $faq->incident_flow_id;
        $this->form_warehouse_id= $faq->warehouse_id;
        $this->qImages = [];
        $this->aImages = [];

        $this->modalOpen = true;
    }

    public function openView(int $id): void
    {
        $this->viewId = $id;
        $this->newComment = '';
        $this->viewOpen = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        $faq = $this->editingId
            ? Faq::findOrFail($this->editingId)
            : new Faq(['created_by' => Auth::id()]);

        $faq->question         = $data['question'];
        $faq->answer           = $data['answer'];
        $faq->incident_flow_id = $data['form_flow_id'];
        $faq->warehouse_id     = $data['form_warehouse_id'] ?? null;
        $faq->updated_by       = Auth::id();

        // Mantener arrays existentes si estamos editando
        $qi = is_array($faq->question_images) ? $faq->question_images : [];
        $ai = is_array($faq->answer_images)   ? $faq->answer_images   : [];

        foreach ($this->qImages as $img) {
            $qi[] = $img->store('faqs', 'public'); // storage/app/public/faqs/...
        }
        foreach ($this->aImages as $img) {
            $ai[] = $img->store('faqs', 'public');
        }

        $faq->question_images = $qi ?: null;
        $faq->answer_images   = $ai ?: null;
        $docPath = $this->docFile ? $this->docFile->store('faqs/docs', 'public') : null;
        $faq->document_path   = $docPath;
        $faq->save();

        $this->dispatch('toast', type: 'success', message: 'FAQ guardada.');
        $this->modalOpen = false;
        $this->resetForm();
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        // Si quieres, restringe por rol: abort_unless(Auth::user()->hasRole('root'), 403);
        Faq::whereKey($id)->delete();
        $this->dispatch('toast', type: 'success', message: 'FAQ eliminada.');
        $this->resetPage();
    }

    public function addComment(int $faqId): void
    {
        $text = trim($this->newComment);
        if ($text === '') return;

        $faq = Faq::findOrFail($faqId);
        $comments = is_array($faq->comments) ? $faq->comments : [];

        $comments[] = [
            'id'        => (string) Str::uuid(),
            'user_id'   => Auth::id(),
            'user_name' => Auth::user()->name ?? 'Usuario',
            'text'      => $text,
            'created_at'=> now()->toIso8601String(),
        ];

        $faq->comments = $comments;
        $faq->save();

        $this->newComment = '';
        $this->dispatch('toast', type: 'success', message: 'Comentario agregado.');
    }

    public function getViewingProperty()
    {
        return $this->viewId
            ? Faq::with(['process:id,name', 'warehouse:id,name', 'author:id,name'])->find($this->viewId)
            : null;
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId',
            'question', 'answer',
            'form_flow_id', 'form_warehouse_id',
            'qImages', 'aImages',
        ]);
    }

    public function render()
    {
        return view('livewire.admin.faqs', [
            'rows'    => $this->rows,
            'viewing' => $this->viewing,
        ]);
    }
}
