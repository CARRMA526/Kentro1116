<?php

namespace App\Livewire\Cases;

use Livewire\Component;

class CaseBoard extends Component
{
    public ?int $caseId = null;

    protected $listeners = ['openCase' => 'open'];

    public function open(int $id): void
    {
        $this->caseId = $id;
    }

    public function render()
    {
        return view('livewire.cases.case-board');
    }
}
