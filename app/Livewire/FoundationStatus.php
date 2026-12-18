<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class FoundationStatus extends Component
{
    public bool $showDetails = false;

    public function toggle(): void
    {
        $this->showDetails = ! $this->showDetails;
    }

    public function render(): View
    {
        return view('livewire.foundation-status');
    }
}
