<?php

namespace App\Livewire\Projects\Actas;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\project\Project;
use App\Models\project\ProjectMinute;
use Illuminate\Support\Str;

class MinutesIndex extends Component
{
    use WithPagination;

    public ?int $project_id = null;
    public ?string $type = null;
    public ?string $status = null;
    public ?string $date_from = null; // Y-m-d
    public ?string $date_to = null;   // Y-m-d
    public string $search = '';

    public array $projects = [];
    public array $types = ['Reunión','Control','Inicio','Cierre','Cambio','Comité','Paso a soporte','Otro'];
    public array $statuses = ['Borrador','Pendiente aprobación','Aprobada','Archivada'];

    protected $queryString = [
        'project_id' => ['except' => null],
        'type'       => ['except' => null],
        'status'     => ['except' => null],
        'date_from'  => ['except' => null],
        'date_to'    => ['except' => null],
        'search'     => ['except' => ''],
    ];

    public function mount(): void
    {
        $this->projects = Project::select('id','name')->orderBy('name')->get()->toArray();
        $this->normalizeFilters();
    }

    /** Normaliza vacíos -> null, y corta espacios en search */
    private function normalizeFilters(): void
    {
        foreach (['project_id','type','status','date_from','date_to'] as $k) {
            if ($this->$k === '' || $this->$k === '0') $this->$k = null;
        }
        $this->search = trim($this->search);
        // fuerza formato Y-m-d (si el navegador manda algo raro)
        foreach (['date_from','date_to'] as $k) {
            if ($this->$k && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->$k)) $this->$k = null;
        }
    }

    protected function base()
    {
        return ProjectMinute::query()
            ->with(['project:id,name','preparedBy:id,name'])
            ->project($this->project_id)
            ->type($this->type)
            ->status($this->status)
            ->dateBetween($this->date_from, $this->date_to)
            ->search($this->search)
            ->orderByDesc('minute_date')
            ->orderByDesc('id');
    }

    /** Resetea paginación y normaliza cuando cambia un filtro */
    public function updated($field): void
    {
        if (in_array($field, ['project_id','type','status','date_from','date_to','search'], true)) {
            $this->normalizeFilters();
            $this->resetPage();
        }
    }

    /** Botón limpiar */
    public function clearFilters(): void
    {
        $this->project_id = null;
        $this->type = null;
        $this->status = null;
        $this->date_from = null;
        $this->date_to = null;
        $this->search = '';
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.projects.actas.index', [
            'minutes' => $this->base()->paginate(15),
        ]);
    }
}
