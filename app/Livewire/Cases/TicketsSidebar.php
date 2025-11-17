<?php

namespace App\Livewire\Cases;

use App\Models\Cases\CaseTicket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class TicketsSidebar extends Component
{
    use WithPagination;

    // Filtros
    #[Url(except: null)]
    public ?int $warehouse_id = null;

    #[Url(except: null)]
    public ?int $tool_id = null;

    #[Url(except: null)]
    public ?string $priority = null;   // Baja|Media|Alta|Crítica

    #[Url(except: null)]
    public ?int $status_id = null;

    #[Url(except: '')]
    public string $search = '';

    // Orden
    #[Url(except: 'date_desc')]
    public string $sort = 'date_desc';  // date_desc|date_asc|prio_desc|prio_asc

    // Paginación
    #[Url(except: 1)]
    public int $page = 1;

    #[On('cases:refresh-list')]
    public function refreshList(): void
    {
        $this->resetPage();
    }

    #[On('cases:update-filters')]
    public function applyFilters(array $filters): void
    {
        $this->warehouse_id = array_key_exists('warehouse_id', $filters) && $filters['warehouse_id'] !== null
            ? (int)$filters['warehouse_id']
            : null;
        $this->tool_id      = array_key_exists('tool_id', $filters) && $filters['tool_id'] !== null
            ? (int)$filters['tool_id']
            : null;
        $this->priority     = $filters['priority'] ?? null;
        $this->status_id    = array_key_exists('status_id', $filters) && $filters['status_id'] !== null
            ? (int)$filters['status_id']
            : null;
        $this->search       = trim($filters['search'] ?? '');
        $allowedSorts       = ['date_desc','date_asc','prio_desc','prio_asc'];
        $this->sort         = in_array($filters['sort'] ?? 'date_desc', $allowedSorts, true)
            ? $filters['sort']
            : 'date_desc';

        $this->resetPage();
    }

    public function updating($name, $value): void
    {
        $this->resetPage();
    }

    private function query(): LengthAwarePaginator
    {
        $search = trim($this->search ?? '');

        $q = CaseTicket::query()
            ->with(['warehouse:id,name', 'tool:id,name', 'status:id,name', 'creator:id,name'])
            ->when($this->warehouse_id, fn ($w) => $w->where('warehouse_id', $this->warehouse_id))
            ->when($this->tool_id, fn ($w) => $w->where('tool_id', $this->tool_id))
            ->when($this->priority, fn ($w) => $w->where('priority', $this->priority))
            ->when($this->status_id, fn($w) => $w->where('status_id', $this->status_id))
            ->when($search !== '', function ($w) use ($search) {
                $w->where(function ($x) use ($search) {
                    $pattern = "%{$search}%";
                    $x->where('title', 'ILIKE', $pattern)
                      ->orWhere('description', 'ILIKE', $pattern)
                      ->orWhere('code', 'ILIKE', $pattern);
                });
            });

        match ($this->sort) {
            'date_asc'  => $q->orderBy('created_at', 'asc'),
            'prio_desc' => $q->orderByRaw("array_position(array['Crítica','Alta','Media','Baja'], priority)"),
            'prio_asc'  => $q->orderByRaw("array_position(array['Baja','Media','Alta','Crítica'], priority)"),
            default     => $q->orderBy('created_at', 'desc'),
        };

        return $q->paginate(10);
    }

    public function render()
    {
        return view('livewire.cases.tickets-sidebar', [
            'rows' => $this->query(),
            'queryParams' => $this->currentQueryParams(),
        ]);
    }

    private function currentQueryParams(): array
    {
        return collect([
            'warehouse_id' => $this->warehouse_id,
            'tool_id'      => $this->tool_id,
            'priority'     => $this->priority,
            'status_id'    => $this->status_id,
            'search'       => $this->search !== '' ? trim($this->search) : null,
            'sort'         => $this->sort !== 'date_desc' ? $this->sort : null,
            'page'         => $this->page > 1 ? $this->page : null,
        ])->filter(fn($value) => !is_null($value) && $value !== '')->all();
    }
}
