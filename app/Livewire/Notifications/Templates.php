<?php


namespace App\Livewire\Notifications;

use App\Models\NotificationsMail\EmailTemplate;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Blade;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class Templates extends Component
{
    use WithPagination;

    /* --------- Filtros --------- */
    public string $q = '';
    public ?string $locale = null;   // ej: 'es'
    public ?string $status = null;   // 'on'|'off'|null

    /* --------- Modal CRUD --------- */
    public bool $showModal = false;
    public ?int $editingId = null;

    /** @var array<string,mixed> */
    public array $form = [
        'key'         => '',
        'locale'      => 'es',
        'subject'     => '',
        'body_blade'  => '',
        'from_name'   => null,
        'from_email'  => null,
        'variables'   => '',   // texto, separado por coma (opcional)
        'is_active'   => true,
    ];

    /* --------- Vista previa --------- */
    public bool $showPreview = false;
    public string $previewHtml = '';
    public array $previewPayload = [
        'ticket'   => 'INC000123',
        'title'    => 'Título de ejemplo',
        'author'   => 'Operador',
        'url'      => 'https://example.com/caso/INC000123',
        'severity' => 'Alta',
    ];

    protected $queryString = ['q','locale','status'];

    /* --------- Validación --------- */
    protected function rules(): array
    {
        return [
            'form.key'        => [
                'required','string','max:160',
                Rule::unique('email_templates','key')
                    ->where(fn($q)=>$q->where('locale',$this->form['locale']))
                    ->ignore($this->editingId)
            ],
            'form.locale'     => ['required','string','max:10'],
            'form.subject'    => ['required','string','max:200'],
            'form.body_blade' => ['required','string'],
            'form.from_name'  => ['nullable','string','max:160'],
            'form.from_email' => ['nullable','email','max:160'],
            'form.variables'  => ['nullable','string','max:2000'],
            'form.is_active'  => ['boolean'],
        ];
    }

    /* --------- Acciones --------- */
    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = [
            'key'         => '',
            'locale'      => $this->locale ?: 'es',
            'subject'     => '',
            'body_blade'  => <<<BLADE
<x-mail::message>
# Asunto de ejemplo

**Hola**, esto es un ejemplo de plantilla.

- Ticket: {{ \$payload["ticket"] ?? "" }}
- Título: {{ \$payload["title"] ?? "" }}
- Severidad: {{ \$severity ?? "N/A" }}

[Ver caso]({{ \$payload["url"] ?? "#" }})

Gracias,<br>
{{ config('app.name') }}
</x-mail::message>
BLADE,
            'from_name'   => config('mail.from.name'),
            'from_email'  => config('mail.from.address'),
            'variables'   => 'ticket,title,author,url,severity',
            'is_active'   => true,
        ];
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $tpl = EmailTemplate::findOrFail($id);
        $this->editingId = $tpl->id;
        $this->form = [
            'key'         => $tpl->key,
            'locale'      => $tpl->locale,
            'subject'     => $tpl->subject,
            'body_blade'  => $tpl->body_blade,
            'from_name'   => $tpl->from_name,
            'from_email'  => $tpl->from_email,
            'variables'   => $tpl->variables ? implode(', ', $tpl->variables) : '',
            'is_active'   => (bool)$tpl->is_active,
        ];
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $payload = [
            'key'         => $this->form['key'],
            'locale'      => $this->form['locale'],
            'subject'     => $this->form['subject'],
            'body_blade'  => $this->form['body_blade'],
            'from_name'   => $this->form['from_name'] ?: null,
            'from_email'  => $this->form['from_email'] ?: null,
            'variables'   => $this->parseVariables($this->form['variables'] ?? ''),
            'is_active'   => (bool)$this->form['is_active'],
        ];

        $this->editingId
            ? EmailTemplate::whereKey($this->editingId)->update($payload)
            : EmailTemplate::create($payload);

        $this->showModal = false;
        session()->flash('ok', $this->editingId ? 'Plantilla actualizada' : 'Plantilla creada');
    }

    public function confirmDelete(int $id): void
    {
        $this->editingId = $id;
        $this->dispatch('confirm-delete');
    }

    public function delete(): void
    {
        if ($this->editingId) {
            EmailTemplate::whereKey($this->editingId)->delete();
            $this->editingId = null;
            session()->flash('ok', 'Plantilla eliminada');
        }
    }

    public function preview(): void
{
    $this->validate([
        'form.subject'    => ['required','string'],
        'form.body_blade' => ['required','string'],
    ]);

    $blade = $this->form['body_blade'];

    // Neutralizar componentes de mail Markdown SOLO para la vista previa
    $repls = [
        // <x-mail::message> ... </x-mail::message>
        '#<\s*x-mail::message\s*>#i'  => '<div style="font-family:ui-sans-serif,system-ui;max-width:640px;margin:0 auto;padding:16px;border:1px solid #e5e7eb;border-radius:12px;">',
        '#<\s*/\s*x-mail::message\s*>#i' => '</div>',

        // <x-mail::button url="...">Texto</x-mail::button>
        '#<\s*x-mail::button[^>]*url="([^"]+)"[^>]*>(.*?)<\s*/\s*x-mail::button\s*>#is' =>
            '<p style="margin:16px 0;"><a href="$1" style="display:inline-block;padding:10px 16px;text-decoration:none;border:1px solid #e5e7eb;border-radius:10px;">$2</a></p>',

        // Otros componentes comunes: panel, table, etc. (opcional)
        '#<\s*x-mail::panel\s*>#i'  => '<div style="padding:12px;border:1px dashed #e5e7eb;border-radius:10px;">',
        '#<\s*/\s*x-mail::panel\s*>#i' => '</div>',
    ];
    foreach ($repls as $pattern => $replacement) {
        $blade = preg_replace($pattern, $replacement, $blade);
    }

    $ctx = [
        'payload'  => $this->previewPayload,
        'severity' => $this->previewPayload['severity'] ?? null,
    ];

    try {
        $html = \Illuminate\Support\Facades\Blade::render($blade, $ctx);
    } catch (\Throwable $e) {
        $html = '<div style="color:#b91c1c;padding:12px;border:1px solid #fecaca;background:#fee2e2">'
              . '<strong>Error al renderizar Blade:</strong><br>' . e($e->getMessage()) . '</div>';
    }

    $this->previewHtml = $html;
    $this->showPreview = true;
}

    /* --------- Helpers --------- */
    protected function parseVariables(string $s): array
    {
        $s = str_replace([';',"\n","\r"], ',', $s);
        return collect(explode(',', $s))
            ->map(fn($v)=>trim($v))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /* --------- Data --------- */
    public function getRowsProperty()
    {
        return EmailTemplate::query()
            ->when($this->q, fn($q)=>$q->where(function($w){
                $w->where('key','ilike','%'.$this->q.'%')
                  ->orWhere('subject','ilike','%'.$this->q.'%');
            }))
            ->when($this->locale, fn($q)=>$q->where('locale',$this->locale))
            ->when($this->status === 'on',  fn($q)=>$q->where('is_active', true))
            ->when($this->status === 'off', fn($q)=>$q->where('is_active', false))
            ->orderBy('key')
            ->paginate(10);
    }

    public function render()
    {
        return view('livewire.notifications.templates');
    }
}
