<?php

namespace App\Livewire\Templates;

use App\Models\User;
use App\Models\Warehouse;
use App\Models\Template\Template;
use App\Models\Template\TemplateModule;
use App\Models\Template\ActivityLogTemplate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class AuditIndex extends Component
{
    use WithPagination;

    // Filtros
    public $warehouseId = null;
    public $templateId  = null;
    public $moduleId    = null;
    public $actorId     = null;
    public $action      = '';
    public $search      = '';
    public $dateFrom    = null;
    public $dateTo      = null;

    public int $perPage = 20;

    // Datos auxiliares
    public array $warehouses   = []; // [{id,name}]
    public array $templates    = []; // [{id,code,name,version}]
    public array $modules      = []; // [{id,code,name}]
    public array $actors       = []; // [{id,name}]
    public array $actionsList  = []; // ['crear','actualizar',...]

    public function mount(): void
    {
        $this->warehouses = Warehouse::query()
            ->orderBy('name')
            ->get(['id','name'])
            ->map(fn($w) => ['id'=>$w->id,'name'=>$w->name])
            ->all();

        $this->actors = User::query()
            ->orderBy('name')
            ->get(['id','name'])
            ->map(fn($u) => ['id'=>$u->id,'name'=>$u->name ?? ('User#'.$u->id)])
            ->all();

        $this->actionsList = ActivityLogTemplate::query()
            ->select('accion')->distinct()->orderBy('accion')->pluck('accion')->all();
    }

    /* ====== Reactividad de filtros ====== */
    public function updatedWarehouseId($val): void
    {
        $this->templateId = null;
        $this->moduleId   = null;
        $this->templates  = Template::query()
            ->where('warehouse_id', (int)$val)
            ->orderBy('name')
            ->get(['id','code','name','version'])
            ->map(fn($t)=>['id'=>$t->id,'code'=>$t->code,'name'=>$t->name,'version'=>$t->version])
            ->all();
        $this->modules = [];
        $this->resetPage();
    }

    public function updatedTemplateId($val): void
    {
        $this->moduleId = null;
        $this->modules = TemplateModule::query()
            ->where('template_id', (int)$val)
            ->orderBy('code')
            ->get(['id','code','name'])
            ->map(fn($m)=>['id'=>$m->id,'code'=>$m->code,'name'=>$m->name])
            ->all();
        $this->resetPage();
    }

    public function updatingSearch()  { $this->resetPage(); }
    public function updatingAction()  { $this->resetPage(); }
    public function updatingActorId() { $this->resetPage(); }
    public function updatingDateFrom(){ $this->resetPage(); }
    public function updatingDateTo()  { $this->resetPage(); }
    public function updatingPerPage() { $this->resetPage(); }

    /* ====== Consulta ====== */
    protected function baseQuery()
    {
        $op = $this->likeOp();
        $s  = trim($this->search);
        $from = $this->dateFrom ? date('Y-m-d 00:00:00', strtotime($this->dateFrom)) : null;
        $to   = $this->dateTo   ? date('Y-m-d 23:59:59', strtotime($this->dateTo))   : null;

        $q = ActivityLogTemplate::query()
            ->with([
                'actor:id,name',
                'template:id,code,name,version,warehouse_id',
                'module:id,code,name,template_id',
            ])
            ->when($this->warehouseId, fn($qq) =>
                $qq->whereHas('template', fn($t) => $t->where('warehouse_id', (int)$this->warehouseId))
            )
            ->when($this->templateId, fn($qq) => $qq->where('template_id', (int)$this->templateId))
            ->when($this->moduleId,   fn($qq) => $qq->where('module_id',   (int)$this->moduleId))
            ->when($this->actorId,    fn($qq) => $qq->where('actor_id',    (int)$this->actorId))
            ->when($this->action !== '', fn($qq) => $qq->where('accion', $this->action))
            ->when($s !== '', function ($qq) use ($s, $op) {
                $like = '%'.$s.'%';
                $qq->where(function ($w) use ($like, $op) {
                    $w->where('accion', $op, $like)
                      ->orWhere('details', $op, $like)
                      ->orWhereHas('template', fn($t) => $t->where('name', $op, $like)->orWhere('code', $op, $like))
                      ->orWhereHas('module',   fn($m) => $m->where('name', $op, $like)->orWhere('code', $op, $like))
                      ->orWhereHas('actor',    fn($a) => $a->where('name', $op, $like));
                });
            })
            ->when($from, fn($qq) => $qq->where('created_at', '>=', $from))
            ->when($to,   fn($qq) => $qq->where('created_at', '<=', $to))
            ->orderByDesc('created_at');

        return $q;
    }

    public function clearFilters(): void
    {
        $this->warehouseId = null;
        $this->templateId  = null;
        $this->moduleId    = null;
        $this->actorId     = null;
        $this->action      = '';
        $this->search      = '';
        $this->dateFrom    = null;
        $this->dateTo      = null;
        $this->templates   = [];
        $this->modules     = [];
        $this->resetPage();
    }

    private function likeOp(): string
    {
        try {
            return \DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        } catch (\Throwable $e) {
            return 'like';
        }
    }

    public function render()
    {
        $items = $this->baseQuery()->paginate($this->perPage);
        $groups = collect($items->items())
            ->groupBy(fn($log) => $log->created_at?->toDateString() ?? '—');

        return view('livewire.templates.audit-index', [
            'items'  => $items,
            'groups' => $groups,
        ]);
    }
}
