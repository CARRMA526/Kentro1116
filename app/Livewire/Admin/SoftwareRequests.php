<?php

namespace App\Livewire\Admin;

use App\Models\SoftwareRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class SoftwareRequests extends Component
{
    use WithPagination;

    // Form
    public string $body = '';

    // Filtros/tabla
    public ?string $status = null;     // filtro estatus
    public string $search = '';
    public int $perPage = 10;

    // Gráficas
    public array $chartStatusLabels = [];
    public array $chartStatusData   = [];
    public array $chartMonthlyLabels = [];
    public array $chartMonthlyData   = [];

    protected $queryString = [
        'status'  => ['except' => ''],
        'search'  => ['except' => ''],
        'perPage' => ['except' => 10],
        'page'    => ['except' => 1],
    ];

    public function mount(): void
    {
        $this->loadCharts();
    }

    public function rules(): array
    {
        return [
            'body' => ['required','string','min:10','max:2000'],
        ];
    }

    public function submit(): void
    {
        $this->validate();

        SoftwareRequest::create([
            'user_id' => Auth::id(),
            'body'    => $this->body,
            'status'  => 'nuevo',
        ]);

        $this->reset('body');
        $this->dispatch('toast', type: 'success', message: 'Solicitud enviada.');
        $this->loadCharts();
        $this->resetPage();
    }

    public function updateStatus(int $id, string $status): void
    {
        if (!in_array($status, \App\Models\SoftwareRequest::STATUSES, true)) return;

        // Solo TI (root o proyectos.interno)
        if (!auth()->user()->hasAnyRole(['root','proyectos.interno'])) return;

        $req = SoftwareRequest::findOrFail($id);
        $req->status = $status;
        $req->handled_by = Auth::id();
        $req->handled_at = now();
        $req->save();

        $this->dispatch('toast', type: 'success', message: 'Estatus actualizado.');
        $this->loadCharts();
    }

    public function delete(int $id): void
    {
        if (!auth()->user()->hasRole('root')) return;
        SoftwareRequest::whereKey($id)->delete();
        $this->dispatch('toast', type: 'success', message: 'Solicitud eliminada.');
        $this->loadCharts();
        $this->resetPage();
    }

    public function updatingSearch()  { $this->resetPage(); }
    public function updatingStatus()  { $this->resetPage(); }

    public function getRowsProperty()
    {
        $q = SoftwareRequest::query()
            ->with(['author:id,name','handler:id,name'])
            ->when($this->status, fn($qq) => $qq->where('status', $this->status))
            ->when($this->search, function ($qq) {
                $s = '%'.$this->search.'%';
                $qq->where(function($w) use ($s) {
                    $w->where('body', 'like', $s)
                      ->orWhereHas('author', fn($a) => $a->where('name', 'like', $s));
                });
            })
            ->orderByDesc('created_at');

        return $q->paginate($this->perPage);
    }

    public function loadCharts(): void
    {
        // ----- Donut por estatus (sirve igual en PG/MySQL/SQLite)
        $status = SoftwareRequest::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $labels = [];
        $data   = [];
        foreach (\App\Models\SoftwareRequest::STATUSES as $st) {
            $labels[] = match ($st) {
                'nuevo'        => 'Nuevo',
                'en_progreso'  => 'En progreso',
                'resuelto'     => 'Resuelto',
                'rechazado'    => 'Rechazado',
                default        => ucfirst($st),
            };
            $data[] = $status[$st] ?? 0;
        }
        $this->chartStatusLabels = $labels;
        $this->chartStatusData   = $data;

        // ----- Serie mensual (últimos 6 meses), según driver
        $from   = Carbon::now()->startOfMonth()->subMonths(5);
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            // PostgreSQL
            $raw = SoftwareRequest::query()
                ->selectRaw("to_char(date_trunc('month', created_at), 'YYYY-MM') as ym, COUNT(*) as total")
                ->where('created_at', '>=', $from)
                ->groupByRaw("date_trunc('month', created_at)")
                ->orderByRaw("date_trunc('month', created_at)")
                ->pluck('total', 'ym')
                ->all();
        } elseif ($driver === 'sqlite') {
            // SQLite (por si lo usas en tests)
            $raw = SoftwareRequest::query()
                ->selectRaw("strftime('%Y-%m', created_at) as ym, COUNT(*) as total")
                ->where('created_at', '>=', $from)
                ->groupBy('ym')
                ->orderBy('ym')
                ->pluck('total', 'ym')
                ->all();
        } else {
            // MySQL/MariaDB
            $raw = SoftwareRequest::query()
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
                ->where('created_at', '>=', $from)
                ->groupBy('ym')
                ->orderBy('ym')
                ->pluck('total', 'ym')
                ->all();
        }

        $labelsM = [];
        $dataM   = [];
        for ($i = 5; $i >= 0; $i--) {
            $m   = Carbon::now()->startOfMonth()->subMonths($i);
            $key = $m->format('Y-m');
            $labelsM[] = $m->isoFormat('MMM YYYY'); // ej: sep 2025
            $dataM[]   = $raw[$key] ?? 0;
        }

        $this->chartMonthlyLabels = $labelsM;
        $this->chartMonthlyData   = $dataM;
    }

    public function render()
    {
        return view('livewire.admin.software-requests', [
            'rows' => $this->rows,
            'statuses' => \App\Models\SoftwareRequest::STATUSES,
        ]);
    }
}
