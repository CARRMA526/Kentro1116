<?php

namespace App\Livewire\Admin;

use App\Models\ChatMessage;
use App\Models\User;
use App\Models\Incident;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

class ChatRoom extends Component
{
    // Inputs
    #[Validate(['required','string','min:1','max:2000'])]
    public string $message = '';

    public string $tagQuery = '';
    public ?int   $tagged_user_id = null;
    public ?string $tagged_name = null;

    // Sugerencias
    public array $suggestions = [];

    // Lista
    public $messages; // collection

    // ===== Modal VER incidente =====
    public bool  $viewOpen = false;
    /** @var array<string,mixed> */
    public array $view = [];

    public function mount(): void
    {
        $this->loadMessages();
    }

    public function loadMessages(): void
    {
        $since = now()->subDay();

        $this->messages = ChatMessage::query()
            ->with(['user:id,name','taggedUser:id,name'])
            ->where('created_at', '>=', $since)
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'             => $m->id,
                'body'           => $m->body,
                'formatted_body' => $m->formatted_body, // con links -INCxxxx-
                'created_at_iso' => $m->created_at_iso, // ISO 8601
                'user'           => $m->user ? ['id'=>$m->user->id, 'name'=>$m->user->name] : null,
                'tagged_user'    => $m->taggedUser ? ['id'=>$m->taggedUser->id, 'name'=>$m->taggedUser->name] : null,
            ])
            ->all();
    }

    // ==== Búsqueda de usuarios (permisivo, solo PHP) ====
    public function updatedTagQuery(): void
    {
        $q = trim((string) ($this->tagQuery ?? ''));
        if (mb_strlen($q, 'UTF-8') < 3) {
            $this->suggestions = [];
            return;
        }

        $needle = mb_strtolower($q, 'UTF-8');

        $candidates = User::query()
            ->where('id', '!=', Auth::id())
            ->orderBy('name')
            ->limit(300)
            ->get(['id','name','email']);

        $out = [];
        foreach ($candidates as $u) {
            $name  = mb_strtolower((string) $u->name,  'UTF-8');
            $email = mb_strtolower((string) $u->email, 'UTF-8');

            if (str_contains($name, $needle) || str_contains($email, $needle)) {
                $out[] = ['id' => $u->id, 'name' => $u->name, 'email' => $u->email];
                if (count($out) >= 8) break;
            }
        }
        $this->suggestions = $out;
    }

    public function selectTag(int $userId): void
    {
        $u = User::find($userId);
        if (!$u) return;
        $this->tagged_user_id = $u->id;
        $this->tagged_name    = $u->name;
        $this->tagQuery       = $u->name;
        $this->suggestions    = [];
    }

    public function clearTag(): void
    {
        $this->tagged_user_id = null;
        $this->tagged_name    = null;
        $this->tagQuery       = '';
        $this->suggestions    = [];
    }

    public function send(): void
    {
        $this->validate();

        ChatMessage::create([
            'user_id'        => Auth::id(),
            'body'           => $this->message,
            'tagged_user_id' => $this->tagged_user_id,
        ]);

        $this->reset(['message','tagQuery','tagged_user_id','tagged_name','suggestions']);
        $this->loadMessages();
        $this->dispatch('toast', type:'success', message:'Mensaje enviado.');
    }

    // ====== Abrir modal de incidente desde el chat ======
    public function openIncidentFromCode(string $code): void
    {
        // Acepta: INC000123, -INC000123-, INC-000123, etc.
        if (!preg_match('/inc-?(\d{3,})/i', $code, $m)) {
            $this->dispatch('toast', type:'error', message:'Código de incidente inválido.');
            return;
        }
        $id = (int) ltrim($m[1], '0'); // 000123 -> 123
        if ($id <= 0) {
            $this->dispatch('toast', type:'error', message:'Código de incidente inválido.');
            return;
        }

        $i = Incident::with([
            'status:id,name','priority:id,name','type:id,name','flow:id,name','responsible:id,name',
            'tool:id,name,version','warehouse:id,name','opener:id,name','closer:id,name',
        ])->find($id);

        if (!$i) {
            $this->dispatch('toast', type:'error', message:'Incidente no encontrado.');
            return;
        }

        $openedAt = $i->opened_at ?? $i->created_at;
        $closedAt = $i->closed_at;

        $this->view = [
            'code'          => 'INC-'.str_pad((string)$i->id, 6, '0', STR_PAD_LEFT),
            'id'            => $i->id,
            'title'         => $i->title,
            'description'   => $i->description,
            'status'        => $i->status?->name,
            'priority'      => $i->priority?->name,
            'type'          => $i->type?->name,
            'flow'          => $i->flow?->name,
            'responsible'   => $i->responsible?->name,
            'warehouse'     => $i->warehouse?->name,
            'tool'          => $i->tool?->name,
            'tool_ver'      => $i->tool?->version,
            'eta_date'      => $i->eta?->toDateString(),
            'eta_ago'       => $i->eta?->diffForHumans(),
            'opened_date'   => $openedAt?->toDateString(),
            'opened_ago'    => $openedAt?->diffForHumans(),
            'opened_by'     => $i->opener?->name,
            'closed_date'   => $closedAt?->toDateString(),
            'closed_ago'    => $closedAt?->diffForHumans(),
            'closed_by'     => $i->closer?->name,
            'closed_reason' => $i->closed_reason,
            'files'         => $i->files ?? [],
            'comments'      => $i->comments ?? [],
            'golive'        => $i->golive ?? 0,
        ];

        $this->viewOpen = true;
    }

    public function closeView(): void
    {
        $this->viewOpen = false;
        $this->view = [];
    }

    public function render()
    {
        return view('livewire.admin.chat-room');
    }
}
