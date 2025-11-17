<?php

namespace App\Livewire\Cases;

use App\Models\Tool;
use App\Models\Warehouse;
use App\Models\IncidentStatus;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class TicketsFilterBar extends Component
{
    #[Url(except: null)]
    public ?int $warehouse_id = null;

    #[Url(except: null)]
    public ?int $tool_id = null;

    #[Url(except: null)]
    public ?string $priority = null;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'date_desc')]
    public string $sort = 'date_desc';

    #[Url(except: null)]
    public ?int $status_id = null;

    public $warehouses = [];
    public $tools      = [];
    public $statuses   = [];

    public function mount(): void
    {
        $this->warehouse_id = $this->warehouse_id ? (int)$this->warehouse_id : null;
        $this->tool_id      = $this->tool_id ? (int)$this->tool_id : null;
        $this->priority     = $this->priority ?: null;
        $this->status_id    = $this->status_id ? (int)$this->status_id : null;
        $this->search       = trim($this->search ?? '');
        $allowedSorts       = ['date_desc','date_asc','prio_desc','prio_asc'];
        $this->sort         = in_array($this->sort, $allowedSorts, true) ? $this->sort : 'date_desc';

        $this->warehouses = Warehouse::query()->orderBy('name')->get(['id', 'name']);
        $this->tools      = Tool::query()->orderBy('name')->get(['id', 'name']);
        $this->statuses   = IncidentStatus::query()->orderBy('name')->get(['id','name']);

        $this->emitFilters();
    }

    public function updated($name, $value): void
    {
        if ($name === 'search') {
            $this->search = trim($value ?? '');
        } elseif (in_array($name, ['warehouse_id', 'tool_id', 'status_id'], true)) {
            $this->$name = ($value === null || $value === '') ? null : (int)$value;
        } elseif ($name === 'priority') {
            $this->priority = ($value === null || $value === '') ? null : $value;
        } elseif ($name === 'sort') {
            $allowed = ['date_desc','date_asc','prio_desc','prio_asc'];
            $this->sort = in_array($value, $allowed, true) ? $value : 'date_desc';
        }

        $this->emitFilters();
    }

    private function emitFilters(): void
    {
        $this->dispatch('cases:update-filters', filters: [
            'warehouse_id' => $this->warehouse_id ?: null,
            'tool_id'      => $this->tool_id ?: null,
            'priority'     => $this->priority ?: null,
            'status_id'    => $this->status_id ?: null,
            'search'       => $this->search,
            'sort'         => $this->sort ?: 'date_desc',
        ]);
    }

    public function render()
    {
        return view('livewire.cases.tickets-filter-bar');
    }
}
