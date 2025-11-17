<?php

namespace App\Livewire\Templates;

use App\Models\Warehouse;
use App\Models\Template\Template;
use App\Models\Template\TemplateModule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class DiffView extends Component
{
    // Filtros (ids de almacén)
    public $warehouseA = null;
    public $warehouseB = null;

    // Datos auxiliares
    public array $warehouses = [];   // [{id,name}]
    public array $warehouseMap = []; // id => name

    // Templates cargados tras comparar
    public ?Template $templateA = null;
    public ?Template $templateB = null;

    // Resultados
    public array $summary = [];
    public array $diffs = [];
    public bool $hasRun = false;

    public function mount(): void
    {
        $list = Warehouse::query()->orderBy('name')->get(['id', 'name']);
        $this->warehouses    = $list->map(fn ($w) => ['id' => $w->id, 'name' => $w->name])->all();
        $this->warehouseMap  = $list->pluck('name', 'id')->all();
    }

    public function updatedWarehouseA(): void
    {
        // Cambiar selección invalida la comparación previa
        $this->resetComparisonState();
    }

    public function updatedWarehouseB(): void
    {
        $this->resetComparisonState();
    }

    public function compare(): void
    {
        $this->validate([
            'warehouseA' => ['required', 'integer', 'different:warehouseB', 'exists:warehouses,id'],
            'warehouseB' => ['required', 'integer', 'exists:warehouses,id'],
        ], [
            'warehouseA.different' => 'Debe elegir dos almacenes distintos.',
        ]);

        $this->templateA = Template::where('warehouse_id', (int) $this->warehouseA)->first();
        $this->templateB = Template::where('warehouse_id', (int) $this->warehouseB)->first();

        if (!$this->templateA || !$this->templateB) {
            $this->summary = [];
            $this->diffs   = [];
            $this->hasRun  = true;
            $this->dispatch('toast', type: 'error', message: 'Alguno de los almacenes no tiene Template asociado.');
            return;
        }

        $modsA = TemplateModule::where('template_id', $this->templateA->id)->get()->keyBy('code');
        $modsB = TemplateModule::where('template_id', $this->templateB->id)->get()->keyBy('code');

        $codes = collect($modsA->keys())->merge($modsB->keys())->unique()->sort()->values();

        $onlyA = $onlyB = $modified = $equal = 0;
        $rows = [];

        foreach ($codes as $code) {
            $mA = $modsA->get($code);
            $mB = $modsB->get($code);

            $changeTypes = [];
            $attA = $this->attachmentKeys($mA?->attachments ?? []);
            $attB = $this->attachmentKeys($mB?->attachments ?? []);
            $testA = $this->attachmentKeys($mA?->tests ?? []);
            $testB = $this->attachmentKeys($mB?->tests ?? []);

            $attOnlyA = array_values(array_diff($attA, $attB));
            $attOnlyB = array_values(array_diff($attB, $attA));
            $testOnlyA = array_values(array_diff($testA, $testB));
            $testOnlyB = array_values(array_diff($testB, $testA));

            if (!$mA && $mB) {
                $category = 'added';
                $onlyB++;
            } elseif ($mA && !$mB) {
                $category = 'removed';
                $onlyA++;
            } else {
                $changed = false;

                if (($mA->status ?? null) !== ($mB->status ?? null)) {
                    $changeTypes[] = 'status';
                    $changed = true;
                }
                if (($mA->name ?? null) !== ($mB->name ?? null)) {
                    $changeTypes[] = 'name';
                    $changed = true;
                }
                if (($mA->photo_path ?? null) !== ($mB->photo_path ?? null)) {
                    $changeTypes[] = 'photo';
                    $changed = true;
                }
                if ($attOnlyA || $attOnlyB) {
                    $changeTypes[] = 'attachments';
                    $changed = true;
                }
                if ($testOnlyA || $testOnlyB) {
                    $changeTypes[] = 'tests';
                    $changed = true;
                }

                if ($changed) {
                    $category = 'modified';
                    $modified++;
                } else {
                    $category = 'equal';
                    $equal++;
                }
            }

            $rows[] = [
                'code' => $code,
                'left' => [
                    'exists'   => (bool) $mA,
                    'name'     => $mA->name ?? null,
                    'status'   => $mA->status ?? null,
                    'photo'    => $mA->photo_path ?? null,
                    'att_cnt'  => count($attA),
                    'test_cnt' => count($testA),
                ],
                'right' => [
                    'exists'   => (bool) $mB,
                    'name'     => $mB->name ?? null,
                    'status'   => $mB->status ?? null,
                    'photo'    => $mB->photo_path ?? null,
                    'att_cnt'  => count($attB),
                    'test_cnt' => count($testB),
                ],
                'att_only_left'   => $attOnlyA,
                'att_only_right'  => $attOnlyB,
                'test_only_left'  => $testOnlyA,
                'test_only_right' => $testOnlyB,
                'category'        => $category,    // added | removed | modified | equal
                'changeTypes'     => $changeTypes, // [status, name, photo, attachments, tests]
            ];
        }

        $this->summary = [
            'total'    => $codes->count(),
            'onlyA'    => $onlyA,
            'onlyB'    => $onlyB,
            'modified' => $modified,
            'equal'    => $equal,
        ];
        $this->diffs  = $rows;
        $this->hasRun = true;
    }

    /** Llave normalizada para comparar adjuntos/pruebas. */
    private function attachmentKeys(array $items): array
    {
        $keys = [];
        foreach ($items as $it) {
            $name = $it['filename'] ?? $it['name'] ?? basename(parse_url(($it['url'] ?? ''), PHP_URL_PATH) ?: '');
            $ver  = (string) ($it['version'] ?? '');
            $keys[] = mb_strtolower(trim($name . '#' . $ver));
        }
        return array_values(array_unique(array_filter($keys)));
    }

    private function whName($id): ?string
    {
        if (!$id) return null;
        return $this->warehouseMap[(int) $id] ?? null;
    }

    private function resetComparisonState(): void
    {
        $this->templateA = null;
        $this->templateB = null;
        $this->summary   = [];
        $this->diffs     = [];
        $this->hasRun    = false;
    }

    public function render()
    {
        return view('livewire.templates.diff-view', [
            'whAName' => $this->whName($this->warehouseA),
            'whBName' => $this->whName($this->warehouseB),
        ]);
    }
}
