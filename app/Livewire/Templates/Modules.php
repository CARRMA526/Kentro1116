<?php

namespace App\Livewire\Templates;

use App\Models\Template\ActivityLogTemplate;
use App\Models\Template\Template;
use App\Models\Template\TemplateModule;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Modules extends Component
{
    use WithPagination, WithFileUploads;

    // Filtros
    public string $search = '';
    public string $status = '';
    public $warehouseId = null; // requerido

    public int $perPage = 5;

    // Datos auxiliares
    public array $warehouses = [];
    public ?int $templateId = null;

    // Modales
    public bool $showCreate = false;
    public bool $showEdit = false;
    public bool $showDelete = false;
    public bool $showView = false;

    public ?int $editingId = null;
    public ?int $deleteId  = null;

    public $photo = null;

    public array $viewModule = [];
    public string $viewNote = '';

    // Formulario
    public array $form = [];

    public function mount(): void
    {
        $this->warehouses = Warehouse::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($w) => ['id' => $w->id, 'name' => $w->name])
            ->all();

        $this->form = $this->blankForm();
    }

    protected function blankForm(): array
    {
        return [
            'code'        => '',
            'name'        => '',
            'description' => '',
            'status'      => TemplateModule::STATUS_APAGADO,
            'photo_path'  => null,
            'attachments' => [],
            'tests'       => [],
            'notes'       => [],
        ];
    }

    /* ===== Handlers de filtros ===== */
    public function updatedWarehouseId($value): void
    {
        if (!$value) {
            $this->templateId = null;
            $this->resetPage();
            return;
        }

        $template = Template::where('warehouse_id', (int) $value)->first();

        if (!$template) {
            $this->templateId = null;
            $this->dispatch('toast', type:'error', message:'No se tiene ningún template para este almacén.');
        } else {
            $this->templateId = $template->id;
        }

        $this->resetPage();
    }

    public function updatingSearch()  { $this->resetPage(); }
    public function updatingStatus()  { $this->resetPage(); }
    public function updatingPerPage() { $this->resetPage(); }

    /* ===== Validación ===== */
    protected function rules(): array
    {
        $templateId = (int) ($this->templateId ?? 0);
        $unique = Rule::unique('template_modules', 'code')
            ->where(fn ($q) => $q->where('template_id', $templateId))
            ->ignore($this->editingId);

        return [
            'form.code'        => ['required','max:100',$unique],
            'form.name'        => ['required','max:255'],
            'form.description' => ['nullable','string'],
            'form.status'      => ['required', Rule::in([
                TemplateModule::STATUS_APAGADO,
                TemplateModule::STATUS_PRENDIDO,
                TemplateModule::STATUS_MODIFICADO,
                TemplateModule::STATUS_NO_INSTALADO,
            ])],
            'photo'                          => ['nullable','image','max:2048'],
            'form.attachments'               => ['array'],
            'form.attachments.*.filename'    => ['nullable','string','max:255'],
            'form.attachments.*.description' => ['nullable','string','max:500'],
            'form.attachments.*.version'     => ['nullable','string','max:50'],
            'form.attachments.*.note'        => ['nullable','string','max:500'],
            'form.attachments.*.file'        => ['nullable','file','mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,zip,rar','max:10240'],
            'form.tests'                     => ['array'],
            'form.tests.*.filename'          => ['nullable','string','max:255'],
            'form.tests.*.description'       => ['nullable','string','max:500'],
            'form.tests.*.version'           => ['nullable','string','max:50'],
            'form.tests.*.file'              => ['nullable','file','mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,zip,rar','max:10240'],
            'form.notes'                     => ['array'],
            'form.notes.*.note'              => ['required','string','max:1000'],
            'form.notes.*.created_at'        => ['nullable','string'],
            'warehouseId'                    => ['required','integer','exists:warehouses,id'],
        ];
    }

    /* ===== CRUD ===== */
    public function openCreate(): void
    {
        if (!$this->warehouseId || !$this->templateId) {
            $this->dispatch('toast', type:'error', message:'Seleccione un almacén con template.');
            return;
        }

        $this->resetValidation();
        $this->form = $this->blankForm();
        $this->photo = null;
        $this->editingId = null;
        $this->showCreate = true;
    }

    public function save(): void
    {
        $this->validate();

        $payload = $this->preparePayload();

        $module = TemplateModule::create($payload + [
            'template_id' => $this->templateId,
            'created_by'  => Auth::id(),
            'modified_by' => Auth::id(),
        ]);

        $this->logActivity('modulo_creado', [
            'code' => $module->code,
            'name' => $module->name,
        ], $module->template_id, $module->id);

        $this->refreshTemplateProgress();

        $this->showCreate = false;
        $this->form = $this->blankForm();
        $this->photo = null;
        $this->dispatch('toast', type:'success', message:'Módulo creado');
        $this->resetPage();
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();

        $m = TemplateModule::whereKey($id)
            ->when($this->templateId, fn($q) => $q->where('template_id', $this->templateId))
            ->firstOrFail();

        $this->editingId = $m->id;
        $this->form = [
            'code'        => $m->code,
            'name'        => $m->name,
            'description' => $m->description,
            'status'      => $m->status,
            'photo_path'  => $m->photo_path,
            'attachments' => collect($m->attachments ?? [])->map(fn ($attachment) => $this->mapAttachmentForForm($attachment))->all(),
            'tests'       => collect($m->tests ?? [])->map(fn ($test) => $this->mapTestForForm($test))->all(),
            'notes'       => collect($m->notes ?? [])->map(fn ($note) => $this->mapNoteForForm($note))->all(),
        ];
        $this->photo = null;
        $this->showEdit = true;
    }

    public function update(): void
    {
        $this->validate();

        $m = TemplateModule::whereKey($this->editingId)
            ->when($this->templateId, fn($q) => $q->where('template_id', $this->templateId))
            ->firstOrFail();

        $payload = $this->preparePayload();

        $m->fill($payload);
        $m->modified_by = Auth::id();
        $m->save();

        $this->logActivity('modulo_actualizado', [
            'code' => $m->code,
            'name' => $m->name,
        ], $m->template_id, $m->id);

        $this->refreshTemplateProgress();

        $this->showEdit = false;
        $this->photo = null;
        $this->dispatch('toast', type:'success', message:'Módulo actualizado');
    }

    public function confirmDelete(int $id): void
    {
        if (! $this->canCurrentUserDeleteModules()) {
            $this->dispatch('toast', type:'error', message:'No tiene permiso para eliminar módulos de este almacén.');
            return;
        }

        $this->deleteId = $id;
        $this->showDelete = true;
    }

    public function delete(): void
    {
        if (! $this->canCurrentUserDeleteModules()) {
            $this->dispatch('toast', type:'error', message:'No tiene permiso para eliminar módulos de este almacén.');
            return;
        }

        $module = TemplateModule::whereKey($this->deleteId)
            ->when($this->templateId, fn($q) => $q->where('template_id', $this->templateId))
            ->first();

        if (!$module) {
            return;
        }

        $templateId = $module->template_id;
        $meta = [
            'code' => $module->code,
            'name' => $module->name,
        ];

        $moduleId = $module->id;
        $module->delete();

        $this->logActivity('modulo_eliminado', $meta, $templateId, $moduleId);

        $this->refreshTemplateProgress();

        $this->showDelete = false;
        $this->dispatch('toast', type:'success', message:'Módulo eliminado');
        $this->resetPage();
    }

    /* ===== Extras del formulario ===== */
    public function addAttachment(): void
    {
        $this->ensureFormArray('attachments');
        $this->form['attachments'][] = $this->blankAttachment();
    }

    public function removeAttachment(int $index): void
    {
        if (!isset($this->form['attachments'][$index])) {
            return;
        }

        unset($this->form['attachments'][$index]);
        $this->form['attachments'] = array_values($this->form['attachments']);
    }

    public function addTest(): void
    {
        $this->ensureFormArray('tests');
        $this->form['tests'][] = $this->blankTest();
    }

    public function removeTest(int $index): void
    {
        if (!isset($this->form['tests'][$index])) {
            return;
        }

        unset($this->form['tests'][$index]);
        $this->form['tests'] = array_values($this->form['tests']);
    }

    public function addNote(): void
    {
        $this->ensureFormArray('notes');
        $this->form['notes'][] = $this->blankNote();
    }

    public function removeNote(int $index): void
    {
        if (!isset($this->form['notes'][$index])) {
            return;
        }

        unset($this->form['notes'][$index]);
        $this->form['notes'] = array_values($this->form['notes']);
    }

    public function removePhoto(): void
    {
        $this->photo = null;
        $this->form['photo_path'] = null;
    }

    public function openView(int $id): void
    {
        $module = TemplateModule::whereKey($id)
            ->when($this->templateId, fn($q) => $q->where('template_id', $this->templateId))
            ->firstOrFail();

        $this->viewModule = [
            'id'          => $module->id,
            'code'        => $module->code,
            'name'        => $module->name,
            'description' => $module->description,
            'status'      => $module->status,
            'photo_path'  => $module->photo_path,
            'attachments' => $module->attachments ?? [],
            'tests'       => $module->tests ?? [],
            'notes'       => $module->notes ?? [],
            'version'     => $module->template?->version,
            'updated_at'  => optional($module->updated_at)->toIso8601String(),
            'created_at'  => optional($module->created_at)->toIso8601String(),
        ];

        $this->viewNote = '';
        $this->showView = true;
    }

    public function addQuickNote(): void
    {
        $moduleId = $this->viewModule['id'] ?? null;
        if (!$moduleId) {
            return;
        }

        Validator::make(
            ['viewNote' => $this->viewNote],
            ['viewNote' => ['required','string','max:1000']]
        )->validate();

        $module = TemplateModule::whereKey($moduleId)
            ->when($this->templateId, fn($q) => $q->where('template_id', $this->templateId))
            ->firstOrFail();

        $notes = collect($module->notes ?? []);
        $notes->push([
            'user_id'    => Auth::id(),
            'note'       => trim($this->viewNote),
            'created_at' => now()->toIso8601String(),
        ]);

        $module->notes = $notes->all();
        $module->modified_by = Auth::id();
        $module->save();

        $this->logActivity('modulo_nota_agregada', [
            'note' => $this->viewNote,
        ], $module->template_id, $module->id);

        $this->viewModule['notes'] = $module->notes;
        $this->viewNote = '';

        $this->dispatch('toast', type:'success', message:'Nota añadida');
    }

    /* ===== Consulta ===== */
    protected function query()
    {
        if (!$this->warehouseId || !$this->templateId) {
            return TemplateModule::query()->whereRaw('1=0');
        }

        $q = TemplateModule::query()
            ->where('template_id', $this->templateId);

        if ($this->search !== '') {
            $s = '%'.$this->search.'%';
            $q->where(function ($w) use ($s) {
                $w->where('name', 'ILIKE', $s)
                  ->orWhere('code', 'ILIKE', $s)
                  ->orWhere('description', 'ILIKE', $s);
            });
        }

        if ($this->status !== '') {
            $q->where('status', $this->status);
        }

        return $q->orderBy('code');
    }

    public function render()
    {
        // re-sincroniza template si hay almacén pero no templateId
        if ($this->warehouseId && !$this->templateId) {
            $this->templateId = Template::where('warehouse_id', (int) $this->warehouseId)->value('id');
        }

        $template = $this->getCurrentTemplate();

        return view('livewire.templates.modules', [
            'items'            => $this->query()->paginate($this->perPage),
            'template'         => $template,
            'canDeleteModules' => $this->canCurrentUserDeleteModules($template),
        ]);
    }

    /* ===== Helpers ===== */
    protected function preparePayload(): array
    {
        $data = $this->form;

        $data['photo_path'] = $this->resolvePhotoPath($data['photo_path'] ?? null);
        $data['attachments'] = $this->normalizeAttachments($data['attachments'] ?? []);
        $data['tests'] = $this->normalizeTests($data['tests'] ?? []);
        $data['notes'] = $this->normalizeNotes($data['notes'] ?? []);

        return [
            'code'        => $data['code'],
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status'],
            'photo_path'  => $data['photo_path'] ?? null,
            'attachments' => $data['attachments'],
            'tests'       => $data['tests'],
            'notes'       => $data['notes'],
        ];
    }

    protected function resolvePhotoPath(?string $currentPath): ?string
    {
        if ($this->photo instanceof TemporaryUploadedFile) {
            return $this->storeUploadedFile($this->photo, 'template-modules/photos');
        }

        return $currentPath ?: null;
    }

    protected function normalizeAttachments(array $attachments): array
    {
        return collect($attachments)
            ->map(function ($attachment) {
                $file = $attachment['file'] ?? null;

                if ($file instanceof TemporaryUploadedFile) {
                    $attachment['url'] = $this->storeUploadedFile($file, 'template-modules/attachments');
                    $attachment['filename'] = $attachment['filename'] ?: $file->getClientOriginalName();
                    $attachment['user_id'] = Auth::id();
                }

                if (empty($attachment['url'])) {
                    return null;
                }

                return [
                    'user_id'     => $attachment['user_id'] ?? Auth::id(),
                    'filename'    => $this->determineFilename($attachment['filename'] ?? null, $attachment['url']),
                    'url'         => $attachment['url'],
                    'description' => $attachment['description'] ?? null,
                    'version'     => $attachment['version'] ?? null,
                    'note'        => $attachment['note'] ?? null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    protected function normalizeTests(array $tests): array
    {
        return collect($tests)
            ->map(function ($test) {
                $file = $test['file'] ?? null;

                if ($file instanceof TemporaryUploadedFile) {
                    $test['url'] = $this->storeUploadedFile($file, 'template-modules/tests');
                    $test['filename'] = $test['filename'] ?: $file->getClientOriginalName();
                    $test['user_id'] = Auth::id();
                }

                if (empty($test['url'])) {
                    return null;
                }

                return [
                    'user_id'     => $test['user_id'] ?? Auth::id(),
                    'filename'    => $this->determineFilename($test['filename'] ?? null, $test['url']),
                    'url'         => $test['url'],
                    'description' => $test['description'] ?? null,
                    'version'     => $test['version'] ?? null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    protected function normalizeNotes(array $notes): array
    {
        return collect($notes)
            ->map(function ($note) {
                $value = trim($note['note'] ?? '');

                if ($value === '') {
                    return null;
                }

                return [
                    'user_id'    => $note['user_id'] ?? Auth::id(),
                    'note'       => $value,
                    'created_at' => $note['created_at'] ?? now()->toIso8601String(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    protected function getCurrentTemplate(): ?Template
    {
        if (! $this->templateId) {
            return null;
        }

        return Template::with('warehouse')->find($this->templateId);
    }

    protected function canCurrentUserDeleteModules(?Template $template = null): bool
    {
        $template = $template ?: $this->getCurrentTemplate();

        if (! $template) {
            return false;
        }

        $warehouseName = Str::lower($template->warehouse?->name ?? '');

        if ($warehouseName !== 'proyectos') {
            return true;
        }

        return Auth::user()?->hasRole('root') ?? false;
    }

    protected function storeUploadedFile(TemporaryUploadedFile $file, string $directory): string
    {
        $path = $file->storePublicly($directory, 'public');

        return Storage::disk('public')->url($path);
    }

    protected function determineFilename(?string $provided, ?string $url): string
    {
        $name = trim($provided ?? '');
        if ($name !== '') {
            return $name;
        }

        if ($url) {
            $path = parse_url($url, PHP_URL_PATH);
            if ($path) {
                return basename($path);
            }
        }

        return 'archivo';
    }

    protected function ensureFormArray(string $key): void
    {
        if (!isset($this->form[$key]) || !is_array($this->form[$key])) {
            $this->form[$key] = [];
        }
    }

    protected function blankAttachment(): array
    {
        return [
            'uid'         => (string) Str::uuid(),
            'user_id'     => Auth::id(),
            'filename'    => '',
            'description' => '',
            'version'     => '',
            'note'        => '',
            'url'         => null,
            'file'        => null,
        ];
    }

    protected function blankTest(): array
    {
        return [
            'uid'         => (string) Str::uuid(),
            'user_id'     => Auth::id(),
            'filename'    => '',
            'description' => '',
            'version'     => '',
            'url'         => null,
            'file'        => null,
        ];
    }

    protected function blankNote(): array
    {
        return [
            'uid'        => (string) Str::uuid(),
            'user_id'    => Auth::id(),
            'note'       => '',
            'created_at' => now()->toIso8601String(),
        ];
    }

    protected function mapAttachmentForForm(array $attachment): array
    {
        return [
            'uid'         => (string) Str::uuid(),
            'user_id'     => $attachment['user_id'] ?? null,
            'filename'    => $attachment['filename'] ?? '',
            'description' => $attachment['description'] ?? '',
            'version'     => $attachment['version'] ?? '',
            'note'        => $attachment['note'] ?? '',
            'url'         => $attachment['url'] ?? null,
            'file'        => null,
        ];
    }

    protected function mapTestForForm(array $test): array
    {
        return [
            'uid'         => (string) Str::uuid(),
            'user_id'     => $test['user_id'] ?? null,
            'filename'    => $test['filename'] ?? '',
            'description' => $test['description'] ?? '',
            'version'     => $test['version'] ?? '',
            'url'         => $test['url'] ?? null,
            'file'        => null,
        ];
    }

    protected function mapNoteForForm(array $note): array
    {
        return [
            'uid'        => (string) Str::uuid(),
            'user_id'    => $note['user_id'] ?? null,
            'note'       => $note['note'] ?? '',
            'created_at' => $note['created_at'] ?? now()->toIso8601String(),
        ];
    }

    protected function refreshTemplateProgress(): void
    {
        if (!$this->templateId) {
            return;
        }

        $totalModules = TemplateModule::where('template_id', $this->templateId)->count();
        $completedModules = TemplateModule::where('template_id', $this->templateId)
            ->where('status', TemplateModule::STATUS_PRENDIDO)
            ->count();

        $percentage = $totalModules > 0
            ? round(($completedModules / $totalModules) * 100, 2)
            : 0;

        Template::whereKey($this->templateId)->update([
            'completeness_percentage' => $percentage,
            'modified_by'             => Auth::id(),
        ]);
    }

    protected function logActivity(string $action, array $details = [], ?int $templateId = null, ?int $moduleId = null): void
    {
        ActivityLogTemplate::create([
            'actor_id'    => Auth::id(),
            'template_id' => $templateId ?? $this->templateId,
            'module_id'   => $moduleId,
            'accion'      => $action,
            'details'     => $details ?: null,
        ]);
    }
}
