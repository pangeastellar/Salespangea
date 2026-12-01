<?php

namespace App\Livewire\Pipeline;

use App\Models\BusinessUnit;
use App\Services\PipelineService;
use Livewire\Component;

class Index extends Component
{
    public string $unitId = '';

    public function render(PipelineService $pipeline)
    {
        abort_unless(auth()->user()->can('pipeline.view') || auth()->user()->can('opportunities.view'), 403);

        return view('livewire.pipeline.index', [
            'summary' => $pipeline->summary($this->unitId ? (int) $this->unitId : null),
            'units' => auth()->user()->canAccessAllUnits() ? BusinessUnit::query()->orderBy('name')->get() : collect(),
        ])->layout('components.layouts.app');
    }
}
