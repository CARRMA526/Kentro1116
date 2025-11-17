<?php


namespace App\Livewire\Notifications;

use App\Models\NotificationsMail\OutboxEmail;
use Livewire\Component;
use Livewire\WithPagination;

class Outbox extends Component
{
    use WithPagination;

    /* --------- Filtros --------- */
    public string $q = ''; // busca en asunto, to, cc, bcc

    /* --------- Modal --------- */
    public bool $showModal = false;
    public ?int $selectedId = null;
    public ?OutboxEmail $selected = null;

    protected $queryString = ['q'];

    /* --------- Data --------- */
    public function getRowsProperty()
    {
        $term = trim($this->q);

        return OutboxEmail::query()
            ->with(['eventType:id,name', 'rule:id,name', 'template:id,key'])
            ->when($term !== '', function ($q) use ($term) {
                // Búsqueda en subject, to_email y texto de cc/bcc (json->text)
                $like = '%'.$term.'%';
                $q->where(function($w) use ($like){
                    $w->where('subject','ilike',$like)
                      ->orWhere('to_email','ilike',$like)
                      ->orWhereRaw("CAST(cc AS text) ILIKE ?", [$like])
                      ->orWhereRaw("CAST(bcc AS text) ILIKE ?", [$like]);
                });
            })
            ->orderByDesc('created_at')
            ->paginate(12);
    }

    public function openDetail(int $id): void
    {
        $this->selectedId = $id;
        $this->selected = OutboxEmail::with(['eventType:id,name','rule:id,name','template:id,key'])->findOrFail($id);
        $this->showModal = true;
    }

    public function closeDetail(): void
    {
        $this->showModal = false;
        $this->selectedId = null;
        $this->selected = null;
    }

    /* --------- Helpers (para la vista) --------- */
    public function emailsList(?array $arr): string
    {
        return collect($arr ?? [])->filter()->implode(', ');
    }

    public function render()
    {
        return view('livewire.notifications.outbox');
    }
}