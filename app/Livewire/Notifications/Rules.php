<?php


namespace App\Livewire\Notifications;

use App\Models\NotificationsMail\EmailTemplate;
use App\Models\NotificationsMail\EventType;
use App\Models\NotificationsMail\NotificationRule;
use App\Models\NotificationsMail\NotificationRuleRecipient;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class Rules extends Component
{
    use WithPagination;

    /* --------- Filtros --------- */
    public string $q = '';
    public ?int $eventTypeId = null;
    public ?string $status = null; // 'on'|'off'|null

    /* --------- Modal CRUD --------- */
    public bool $showModal = false;
    public ?int $editingId = null;

    /** @var array<string,mixed> */
    public array $form = [
        'name'             => '',
        'event_type_id'    => null,
        'template_id'      => null,
        'is_enabled'       => true,
        'delivery_mode'    => 'instant',
        'throttle_minutes' => 0,
        'quiet_from'       => null,  // "22:00"
        'quiet_to'         => null,  // "07:00"
        'quiet_tz'         => 'America/Santiago',
        'conditions'       => [/* ej: 'severity'=>[] */],
        'emails'           => '',    // ayuda MVP: lista separada por coma/espacio
    ];

    /* --------- Catálogos para selects --------- */
    public $eventTypes = [];
    public $templates  = [];

    protected $queryString = ['q','eventTypeId','status'];

    public function mount(): void
    {
        $this->eventTypes = EventType::orderBy('name')->get(['id','name'])->toArray();
        $this->templates  = EmailTemplate::where('is_active', true)->orderBy('key')->get(['id','key'])->toArray();
    }

    /* --------- Reglas de validación --------- */
    protected function rules(): array
    {
        return [
            'form.name'             => ['required','string','max:160'],
            'form.event_type_id'    => ['required', Rule::exists('event_types','id')],
            'form.template_id'      => ['nullable', Rule::exists('email_templates','id')],
            'form.is_enabled'       => ['boolean'],
            'form.delivery_mode'    => ['required', Rule::in(['instant','digest'])],
            'form.throttle_minutes' => ['integer','min:0','max:1440'],
            'form.quiet_from'       => ['nullable','date_format:H:i'],
            'form.quiet_to'         => ['nullable','date_format:H:i'],
            'form.quiet_tz'         => ['nullable','string','max:64'],
            'form.conditions'       => ['array'],
            'form.emails'           => ['nullable','string','max:2000'],
        ];
    }

    /* --------- Acciones CRUD --------- */
    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = [
            'name'             => '',
            'event_type_id'    => $this->eventTypeId,
            'template_id'      => null,
            'is_enabled'       => true,
            'delivery_mode'    => 'instant',
            'throttle_minutes' => 0,
            'quiet_from'       => null,
            'quiet_to'         => null,
            'quiet_tz'         => 'America/Santiago',
            'conditions'       => [],
            'emails'           => '',
        ];
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $rule = NotificationRule::with('recipients')->findOrFail($id);
        $quiet = $rule->quiet_hours ?? [];
        $emails = $rule->recipients
            ->where('type','email')
            ->map(fn($r) => $r->email)
            ->filter()
            ->implode(', ');

        $this->editingId = $rule->id;
        $this->form = [
            'name'             => $rule->name,
            'event_type_id'    => $rule->event_type_id,
            'template_id'      => $rule->template_id,
            'is_enabled'       => (bool)$rule->is_enabled,
            'delivery_mode'    => $rule->delivery_mode,
            'throttle_minutes' => (int)$rule->throttle_minutes,
            'quiet_from'       => $quiet['from'] ?? null,
            'quiet_to'         => $quiet['to'] ?? null,
            'quiet_tz'         => $quiet['tz'] ?? 'America/Santiago',
            'conditions'       => $rule->conditions ?? [],
            'emails'           => $emails,
        ];
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $payload = [
            'name'             => $this->form['name'],
            'event_type_id'    => $this->form['event_type_id'],
            'template_id'      => $this->form['template_id'] ?: null,
            'is_enabled'       => $this->form['is_enabled'],
            'delivery_mode'    => $this->form['delivery_mode'],
            'throttle_minutes' => $this->form['throttle_minutes'],
            'conditions'       => $this->form['conditions'] ?? [],
            'quiet_hours'      => $this->buildQuietHours(),
        ];

        $rule = $this->editingId
            ? tap(NotificationRule::findOrFail($this->editingId))->update($payload)
            : NotificationRule::create($payload);

        $this->syncEmails($rule, $this->form['emails'] ?? '');

        $this->showModal = false;
        session()->flash('ok', $this->editingId ? 'Regla actualizada' : 'Regla creada');
    }

    public function confirmDelete(int $id): void
    {
        $this->editingId = $id;
        $this->dispatch('confirm-delete'); // lo escucha la vista (JS)
    }

    public function delete(): void
    {
        if ($this->editingId) {
            NotificationRule::whereKey($this->editingId)->delete();
            $this->editingId = null;
            session()->flash('ok', 'Regla eliminada');
        }
    }

    /* --------- Helpers --------- */
    protected function buildQuietHours(): ?array
    {
        if (!$this->form['quiet_from'] && !$this->form['quiet_to']) return null;
        return [
            'from' => $this->form['quiet_from'],
            'to'   => $this->form['quiet_to'],
            'tz'   => $this->form['quiet_tz'] ?: 'America/Santiago',
        ];
    }

    protected function parseEmails(string $s): array
    {
        $s = str_replace([';',"\n","\r"], ',', $s);
        $parts = collect(explode(',', $s))
            ->map(fn($e) => trim($e))
            ->filter(fn($e) => $e && filter_var($e, FILTER_VALIDATE_EMAIL));
        return $parts->values()->all();
    }

    protected function syncEmails(NotificationRule $rule, string $emails): void
    {
        $list = $this->parseEmails($emails);
        // borra solo los de tipo 'email' (MVP)
        NotificationRuleRecipient::where('rule_id',$rule->id)
            ->where('type','email')->delete();

        foreach ($list as $e) {
            NotificationRuleRecipient::create([
                'rule_id' => $rule->id,
                'type'    => 'email',
                'email'   => $e,
            ]);
        }
    }

    /* --------- Render --------- */
    public function getRowsProperty()
    {
        $q = NotificationRule::query()
            ->with(['eventType:id,name','template:id,key'])
            ->when($this->q, fn($qq) =>
                $qq->where(function($w){
                    $w->where('name','ilike','%'.$this->q.'%');
                })
            )
            ->when($this->eventTypeId, fn($qq) => $qq->where('event_type_id',$this->eventTypeId))
            ->when($this->status === 'on',  fn($qq) => $qq->where('is_enabled', true))
            ->when($this->status === 'off', fn($qq) => $qq->where('is_enabled', false))
            ->orderByDesc('updated_at');

        return $q->paginate(10);
    }

    public function render()
    {
        return view('livewire.notifications.rules');
    }
}