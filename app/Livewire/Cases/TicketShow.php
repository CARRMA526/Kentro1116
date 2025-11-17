<?php

namespace App\Livewire\Cases;

use App\Models\Cases\CaseInteraction;
use App\Models\Cases\CaseInteractionFile;
use App\Models\Cases\CaseTicket;
use App\Models\Tool;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class TicketShow extends Component
{
    use WithFileUploads;

    public ?string $code = null;
    public ?CaseTicket $ticket = null;
    public bool $isCreating = false;
    public bool $canManage = false;
    public bool $formCollapsed = false;

    // Form fields
    public ?int $warehouse_id = null;
    public ?int $tool_id      = null;
    public string $priority   = 'Media';
    public ?int $status_id    = null;
    public ?string $title     = null;
    public ?string $description = null;
    public ?string $external_ticket = null;
    public ?string $eta = null;

    // New interaction
    public ?string $new_body = null;
    /** @var array<\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $new_files = [];

    // Catalogues
    public $warehouses = [];
    public $tools      = [];
    public $statuses   = [];
    public ?int $default_status_id = null;

    public function mount(?string $code = null): void
    {
        $this->warehouses = Warehouse::query()->orderBy('name')->get(['id', 'name']);
        $this->tools      = Tool::query()->orderBy('name')->get(['id', 'name']);
        $this->statuses   = \App\Models\IncidentStatus::query()->orderBy('name')->get(['id','name']);
        $this->default_status_id = $this->statuses->firstWhere('name', 'Creado')?->id
            ?? $this->statuses->first()?->id;

        if ($code) {
            $this->loadTicket($code);
        } else {
            $this->status_id = $this->default_status_id;
        }
    }

    #[On('cases:start-create')]
    public function startCreate(): void
    {
        $this->ensureAuthenticated();

        $this->isCreating = true;
        $this->ticket     = null;
        $this->code       = null;
        $this->canManage  = true;

        $this->resetFormFields();
        $this->resetValidation();
    }

    private function ensureAuthenticated(): void
    {
        abort_unless(Auth::check(), 403);
    }

    private function resetFormFields(): void
    {
        $this->warehouse_id    = null;
        $this->tool_id         = null;
        $this->priority        = 'Media';
        $this->status_id       = $this->default_status_id;
        $this->title           = null;
        $this->description     = null;
        $this->external_ticket = null;
        $this->eta             = null;
        $this->new_body        = null;
        $this->new_files       = [];
    }

    private function loadTicket(string $code): void
    {
        $this->ticket = CaseTicket::query()
            ->with(['warehouse:id,name', 'tool:id,name', 'status:id,name', 'creator:id,name'])
            ->where('code', $code)
            ->firstOrFail();

        $this->code       = $code;
        $this->isCreating = false;

        $user = Auth::user();
        $this->canManage = $user
            && (
                (method_exists($user, 'hasRole') && $user->hasRole('root')) ||
                $user->id === (int) $this->ticket->creator_id
            );

        $this->warehouse_id    = $this->ticket->warehouse_id;
        $this->tool_id         = $this->ticket->tool_id;
        $this->priority        = $this->ticket->priority ?? 'Media';
        $this->status_id       = $this->ticket->status_id ?? $this->default_status_id;
        $this->title           = $this->ticket->title;
        $this->description     = $this->ticket->description;
        $this->external_ticket = $this->ticket->external_ticket;
        $this->eta             = optional($this->ticket->eta)?->format('Y-m-d');

        $this->new_body  = null;
        $this->new_files = [];
        $this->resetValidation();
        $this->formCollapsed = false;
    }

    public function saveTicket()
    {
        if ($this->isCreating) {
            $this->ensureAuthenticated();
        } else {
            abort_unless($this->ticket && $this->canManage, 403);
        }

        $data = $this->validate([
            'warehouse_id'    => ['required', 'integer', Rule::exists('warehouses', 'id')],
            'tool_id'         => ['nullable', 'integer', Rule::exists('tools', 'id')],
            'priority'        => ['required', Rule::in(['Baja', 'Media', 'Alta', 'Crítica'])],
            'status_id'       => ['nullable', 'integer', Rule::exists('incident_statuses', 'id')],
            'title'           => ['required', 'string', 'max:255'],
            'description'     => ['nullable', 'string'],
            'external_ticket' => ['nullable', 'string', 'max:100'],
            'eta'             => ['nullable', 'date'],
        ]);
        $data['status_id'] = $data['status_id'] ?? $this->default_status_id;

        if ($this->isCreating) {
            $ticket = CaseTicket::create([
                'title'           => $data['title'],
                'description'     => $data['description'] ?? null,
                'external_ticket' => $data['external_ticket'] ?? null,
                'warehouse_id'    => $data['warehouse_id'],
                'tool_id'         => $data['tool_id'] ?? null,
                'priority'        => $data['priority'],
                'status_id'       => $data['status_id'] ?? null,
                'eta'             => $data['eta'] ?? null,
                'creator_id'      => Auth::id(),
            ]);

            $this->dispatch('toast', body: 'Caso creado');
            $this->dispatch('cases:refresh-list');

            return redirect()->route('cases.show', $ticket->code);
        }

        $this->ticket->update([
            'title'           => $data['title'],
            'description'     => $data['description'] ?? null,
            'external_ticket' => $data['external_ticket'] ?? null,
            'warehouse_id'    => $data['warehouse_id'],
            'tool_id'         => $data['tool_id'] ?? null,
            'priority'        => $data['priority'],
            'status_id'       => $data['status_id'] ?? null,
            'eta'             => $data['eta'] ?? null,
        ]);

        $this->ticket->refresh()->load(['warehouse:id,name', 'tool:id,name', 'status:id,name', 'creator:id,name']);
        $this->loadTicket($this->ticket->code);

        $this->dispatch('toast', body: 'Caso actualizado');
        $this->dispatch('cases:refresh-list');
    }

    public function toggleForm(): void
    {
        $this->formCollapsed = !$this->formCollapsed;
    }

    public function addInteraction(): void
    {
        abort_unless($this->ticket && $this->canManage, 403);

        $payload = $this->validate([
            'new_body'    => ['required', 'string', 'min:2'],
            'new_files'   => ['array', 'max:10'],
            'new_files.*' => ['file', 'max:10240'],
        ], [
            'new_body.required' => 'Escribe un comentario.',
            'new_files.max'     => 'Máximo 10 archivos.',
        ]);

        $interaction = CaseInteraction::create([
            'case_ticket_id' => $this->ticket->id,
            'user_id'        => Auth::id(),
            'body'           => trim($payload['new_body']),
            'interacted_at'  => now(),
        ]);

        foreach ($this->new_files as $file) {
            $storedPath = $file->store("cases/{$this->ticket->code}/interactions/{$interaction->id}", 'public');

            CaseInteractionFile::create([
                'case_interaction_id' => $interaction->id,
                'disk'                => 'public',
                'path'                => $storedPath,
                'original_name'       => $file->getClientOriginalName(),
                'mime'                => $file->getMimeType(),
                'size'                => $file->getSize(),
            ]);
        }

        $this->reset(['new_body', 'new_files']);
        $this->dispatch('toast', body: 'Interacción guardada');
    }

    public function deleteInteraction(int $interactionId): void
    {
        abort_unless($this->ticket && $this->canManage, 403);

        $interaction = CaseInteraction::query()
            ->where('case_ticket_id', $this->ticket->id)
            ->findOrFail($interactionId);

        $interaction->delete();
        $this->dispatch('toast', body: 'Interacción eliminada');
    }

    public function render()
    {
        $interactions = collect();

        if ($this->ticket) {
            $interactions = $this->ticket->interactions()
                ->with(['user:id,name', 'files:id,case_interaction_id,original_name,path,disk,size'])
                ->orderByDesc('interacted_at')
                ->get();
        }

        return view('livewire.cases.ticket-show', [
            'interactions' => $interactions,
        ]);
    }
}
