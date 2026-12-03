<?php

namespace App\Livewire\Opportunities;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Services\OpportunityService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use DeletesAsSuperAdmin;
    use WithPagination;

    public string $mode = 'list';

    public string $search = '';

    public ?int $pendingId = null;

    public ?int $pendingStage = null;

    public string $lostReason = '';

    public function moveCard(int $opportunityId, int $stageId, OpportunityService $opportunities): void
    {
        $stage = OpportunityStage::query()->findOrFail($stageId);
        if ($stage->is_lost) {
            $this->pendingId = $opportunityId;
            $this->pendingStage = $stageId;

            return;
        }

        $opportunities->moveStage(auth()->user(), Opportunity::query()->findOrFail($opportunityId), $stageId);
    }

    public function confirmLost(OpportunityService $opportunities): void
    {
        $opportunities->moveStage(auth()->user(), Opportunity::query()->findOrFail($this->pendingId), (int) $this->pendingStage, $this->lostReason);
        $this->reset(['pendingId', 'pendingStage', 'lostReason']);
    }

    public function deleteEntry(int $id): void
    {
        $opportunity = Opportunity::query()->findOrFail($id);
        if ($this->deleteModel($opportunity)) {
            session()->flash('status', 'Opportunity removed.');
        }
    }

    public function render()
    {
        abort_unless(auth()->user()->can('opportunities.view'), 403);
        $stages = OpportunityStage::query()->where('is_active', true)->orderBy('sort_order')->get();
        $query = Opportunity::query()->with(['account', 'owner', 'stage', 'businessUnit'])
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'));

        return view('livewire.opportunities.index', [
            'stages' => $stages,
            'opportunities' => $this->mode === 'list' ? (clone $query)->latest('id')->paginate(15) : collect(),
            'board' => $this->mode === 'board'
                ? $query->get()->groupBy('opportunity_stage_id')
                : collect(),
        ])->layout('components.layouts.app');
    }
}
