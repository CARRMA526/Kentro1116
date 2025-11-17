<?php

namespace App\Livewire\Templates;

use App\Models\Template\ActivityLogTemplate;
use App\Models\Template\Template as TemplateModel;
use App\Models\Template\TemplateModule;
use App\Models\Warehouse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;


#[Layout('layouts.app')]
class Template extends Component
{
    use WithPagination;

    // Filtros
    public string $search = '';
    public string $status = '';
    public $warehouseId = '';
    public $version = '';

    public int $perPage = 12;

    // Datos auxiliares
    public array $warehouses = [];
    public ?int $masterWarehouseId = null;

    // Formularios, catálogos y modales
    public array $statusOptions = [
        'draft' => 'En progreso',
        'active' => 'Completado',
    ];

    public bool $showCreate = false;
    public bool $showEdit = false;
    public bool $showDelete = false;
    public bool $showClone = false;
    public bool $isCloning = false;

    public ?int $editingId = null;
    public ?int $deleteId = null;
    public ?int $cloneId = null;
    public $cloneWarehouseId = null;
    public string $cloneName = '';
 
    public array $form = [
        'code' => '',
        'name' => '',
        'description' => '',
        'status' => 'draft',
        'version' => 1,
        'warehouse_id' => null,
    ];

    public function mount(): void
    {
        $this->warehouses = Warehouse::query()
            ->orderBy('name')
            ->get(['id','name'])
            ->map(fn ($w) => ['id' => $w->id, 'name' => $w->name])
            ->all();

        $this->masterWarehouseId = Warehouse::where('name', 'Maestro')->value('id');
    }

    public function updatingSearch()     { $this->resetPage(); }
    public function updatingStatus()     { $this->resetPage(); }
    public function updatingWarehouseId(){ $this->resetPage(); }
    public function updatingVersion()    { $this->resetPage(); }

    public function rules(): array
    {
        return [
            'form.code' => [
                'required','max:100',
                Rule::unique('templates','code')->ignore($this->editingId),
            ],
            'form.name' => ['required','max:255'],
            'form.description' => ['nullable','string'],
            'form.status' => ['required', Rule::in(array_keys($this->statusOptions))],
            'form.version' => ['required','integer','min:1'],
            'form.warehouse_id' => [
                'required',
                'integer',
                'exists:warehouses,id',
                Rule::unique('templates','warehouse_id')->ignore($this->editingId),
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'form.warehouse_id.unique' => 'Este almacén ya tiene un template asignado.',
        ];
    }

    /* =========================
       CRUD básico
    ==========================*/
    public function openCreate(): void
    {
        $this->resetValidation();
        $this->form = [
            'code' => '',
            'name' => '',
            'description' => '',
            'status' => 'draft',
            'version' => 1,
            'warehouse_id' => $this->warehouseId ?: ($this->warehouses[0]['id'] ?? null),
        ];
        $this->editingId = null;
        $this->showCreate = true;
    }

    public function save(): void
    {
        $this->validate();
        $payload = $this->form;
        $payload['created_by'] = Auth::id();
        $payload['modified_by'] = Auth::id();

        $template = TemplateModel::create($payload);

        $this->logActivity('template_creado', [
            'code' => $template->code,
            'name' => $template->name,
        ], $template->id);

        $this->showCreate = false;
        $this->dispatch('toast', type:'success', message:'Template creado');
        $this->resetPage();
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $model = TemplateModel::findOrFail($id);
        $this->editingId = $id;
        $this->form = [
            'code' => $model->code,
            'name' => $model->name,
            'description' => $model->description,
            'status' => $model->status,
            'version' => $model->version,
            'warehouse_id' => $model->warehouse_id,
        ];
        $this->showEdit = true;
    }

    public function update(): void
    {
        $this->validate();
        $model = TemplateModel::findOrFail($this->editingId);
        $model->fill($this->form);
        $model->modified_by = Auth::id();
        $model->save();

        $this->logActivity('template_actualizado', [
            'code' => $model->code,
            'name' => $model->name,
        ], $model->id);

        $this->showEdit = false;
        $this->dispatch('toast', type:'success', message:'Template actualizado');
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->showDelete = true;
    }

    public function delete(): void
    {
        $template = TemplateModel::findOrFail($this->deleteId);
        $templateId = $template->id;
        $meta = [
            'code' => $template->code,
            'name' => $template->name,
        ];
        $this->logActivity('template_eliminado', $meta, $templateId);
        $template->delete();
        $this->showDelete = false;
        $this->dispatch('toast', type:'success', message:'Template eliminado');
        $this->resetPage();
    }

    /* =========================
       Clonado (solo Template, módulos se agregan luego)
    ==========================*/
    public function openClone(int $id): void
    {
        $model = TemplateModel::findOrFail($id);
        $this->cloneId = $id;
        $this->cloneWarehouseId = null;
        $this->cloneName = $model->name.' copia';
        $this->isCloning = false;
        $this->showClone = true;
    }

    public function doClone(): void
 {
   
        Validator::make(
            [
                'cloneWarehouseId' => $this->cloneWarehouseId,
                'cloneName'        => trim($this->cloneName),
            ],
            [
                'cloneWarehouseId' => ['required','integer','exists:warehouses,id'],
                'cloneName'        => ['required','string','max:255'],
            ],
            [
                'cloneWarehouseId.required' => 'Seleccione el almacén destino.',
                'cloneName.required'        => 'Ingrese un nombre para el nuevo template.',
            ]
        )->validate();

     if (!$this->cloneId) {
         $this->addError('cloneWarehouseId', 'Seleccione un template a copiar.');
         return;
     }

     $model = TemplateModel::findOrFail($this->cloneId);
     $targetWh = (int) $this->cloneWarehouseId;

     if (TemplateModel::where('warehouse_id', $targetWh)->exists()) {
         $this->addError('cloneWarehouseId', 'Ese almacén ya tiene un template.');
         $this->isCloning = false;
         return;
     }

     $this->isCloning = true;

     try {
         DB::beginTransaction();

         // Garantiza code único para la copia
         $base = Str::of($model->code)->slug('-');
         $newCode = (string) $base;
         $i = 1;
         while (TemplateModel::where('code', $newCode)->exists()) {
             $newCode = $base.'-'.($i++);
         }

            $newTemplate = TemplateModel::create([
                'code'        => $newCode,
                'warehouse_id'=> $targetWh,
                'name'        => trim($this->cloneName) !== '' ? trim($this->cloneName) : $model->name.' copia',
                'description' => $model->description,
                'status'      => $model->status,
                'version'     => $model->version,
                'created_by'  => Auth::id(),
                'modified_by' => Auth::id(),
             'completeness_percentage' => 0,
             'notes'       => $model->notes,
         ]);

            $this->duplicateModules($model, $newTemplate);

            $this->logActivity('template_clonado', [
                'desde_template_id' => $model->id,
                'hacia_template_id' => $newTemplate->id,
                'desde_code' => $model->code,
                'hacia_code' => $newTemplate->code,
            ], $newTemplate->id);

            DB::commit();

         // Traza de éxito
        
     } catch (\Throwable $e) {
         DB::rollBack();
         report($e);
         $this->isCloning = false;

         // Traza de error
        

         $this->dispatch('toast', type:'error', message:'Ocurrió un error al copiar el template.');
         return;
     }

        $this->isCloning = false;
        $this->showClone = false;
        $this->cloneName = '';
        $this->cloneWarehouseId = null;
        $this->dispatch('toast', type:'success', message:'Template copiado');
        $this->resetPage();
    }

    protected function duplicateModules(TemplateModel $source, TemplateModel $target): void
    {
        $modules = TemplateModule::where('template_id', $source->id)
            ->orderBy('code')
            ->get();

        $total = $modules->count();
        $completed = 0;

        foreach ($modules as $module) {
            $clone = $module->replicate([
                'template_id',
                'created_by',
                'modified_by',
                'photo_path',
                'attachments',
                'tests',
                'notes',
            ]);

            $clone->template_id = $target->id;
            $clone->created_by = Auth::id();
            $clone->modified_by = Auth::id();
            $clone->photo_path = $this->duplicateAsset($module->photo_path, 'template-modules/photos');
            $clone->attachments = $this->duplicateFileCollection($module->attachments ?? [], 'template-modules/attachments');
            $clone->tests = $this->duplicateFileCollection($module->tests ?? [], 'template-modules/tests');
            $clone->notes = $module->notes ?? [];
            $clone->save();

            $this->logActivity('modulo_clonado', [
                'desde_module_id' => $module->id,
                'codigo' => $clone->code,
            ], $target->id, $clone->id);

            if ($module->status === TemplateModule::STATUS_PRENDIDO) {
                $completed++;
            }
        }

        $percentage = $total > 0 ? round(($completed / $total) * 100, 2) : 0;

        $target->update([
            'completeness_percentage' => $percentage,
            'modified_by' => Auth::id(),
        ]);
    }

    protected function duplicateFileCollection(array $items, string $directory): array
    {
        return collect($items)
            ->map(function ($item) use ($directory) {
                if (!is_array($item)) {
                    return $item;
                }

                $item['url'] = $this->duplicateAsset($item['url'] ?? null, $directory);

                return $item;
            })
            ->all();
    }

    protected function duplicateAsset(?string $url, string $directory): ?string
    {
        if (!$url) {
            return null;
        }

        $storagePath = $this->resolveStoragePathFromUrl($url);
        if (!$storagePath) {
            return $url;
        }

        $directory = trim($directory, '/');
        $extension = pathinfo($storagePath, PATHINFO_EXTENSION);
        $newPath = $directory.'/'.Str::uuid().($extension ? '.'.$extension : '');

        if (!Storage::disk('public')->copy($storagePath, $newPath)) {
            return $url;
        }

        return Storage::disk('public')->url($newPath);
    }

    protected function resolveStoragePathFromUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH) ?? $url;
        if (!$path) {
            return null;
        }

        $path = ltrim($path, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return Storage::disk('public')->exists($path) ? $path : null;
    }

    /* =========================
       Consulta para dashboard
    ==========================*/
    protected function query()
    {
        $q = TemplateModel::query()
            ->select('templates.*')
            ->with(['warehouse','creator'])
            // agregados de instancias: count y avg, excluyendo Maestro si existe
            ->selectSub(
                TemplateModule::selectRaw('COUNT(*)')
                    ->whereColumn('template_id', 'templates.id'),
                'modules_count'
            )
            ->selectSub(
                TemplateModel::selectRaw('COUNT(*)')
                    ->whereColumn('code', 'templates.code')
                    ->when($this->masterWarehouseId, fn($s) => $s->where('warehouse_id','!=',$this->masterWarehouseId)),
                'instances_count'
            )
            ->selectSub(
                TemplateModel::selectRaw('COALESCE(AVG(completeness_percentage),0)')
                    ->whereColumn('code', 'templates.code')
                    ->when($this->masterWarehouseId, fn($s) => $s->where('warehouse_id','!=',$this->masterWarehouseId)),
                'instances_avg_pct'
            );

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

        if ($this->warehouseId !== '' && $this->warehouseId !== null) {
            $q->where('warehouse_id', (int) $this->warehouseId);
        }

        if ($this->version !== '') {
            $q->where('version', (int) $this->version);
        }

        return $q->orderByDesc('updated_at');
    }

    public function render()
    {
        return view('livewire.templates.template', [
            'items' => $this->query()->paginate($this->perPage),
        ]);
    }

    protected function logActivity(string $action, array $details = [], ?int $templateId = null, ?int $moduleId = null): void
    {
        ActivityLogTemplate::create([
            'actor_id'    => Auth::id(),
            'template_id' => $templateId,
            'module_id'   => $moduleId,
            'accion'      => $action,
            'details'     => $details ?: null,
        ]);
    }
}
