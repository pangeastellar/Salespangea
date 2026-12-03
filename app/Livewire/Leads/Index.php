<?php

namespace App\Livewire\Leads;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\BusinessUnit;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\MetaCampaign;
use App\Models\User;
use App\Services\LeadService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use DeletesAsSuperAdmin;
    use WithPagination;

    public string $search = '';

    public string $stageId = '';

    public string $sourceId = '';

    public string $ownerId = '';

    public string $unitId = '';

    public string $priority = '';

    public string $createdFrom = '';

    public string $createdTo = '';

    public bool $includeArchived = false;

    public string $channel = '';

    public string $campaignId = '';

    public string $campaignBrand = '';

    public array $selected = [];

    public string $assignTo = '';

    public string $bulkStageId = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'stageId', 'sourceId', 'ownerId', 'unitId', 'priority', 'createdFrom', 'createdTo', 'includeArchived', 'channel', 'campaignId', 'campaignBrand'], true)) {
            $this->resetPage();
        }
    }

    public function bulkAssign(LeadService $leads): void
    {
        $count = $leads->bulkAssign(auth()->user(), $this->selected, (int) $this->assignTo);
        $this->selected = [];
        session()->flash('status', $count.' lead(s) reassigned.');
    }

    public function bulkStatus(LeadService $leads): void
    {
        $count = $leads->bulkStatus(auth()->user(), $this->selected, (int) $this->bulkStageId);
        $this->selected = [];
        session()->flash('status', $count.' lead(s) updated.');
    }

    public function deleteEntry(int $id, LeadService $leads): void
    {
        $lead = Lead::query()->findOrFail($id);
        $this->ensureSuperAdmin();
        try {
            $leads->delete(auth()->user(), $lead);
        } catch (ValidationException $exception) {
            $this->deletionBlocked($exception);

            return;
        }
        session()->flash('status', 'Lead deleted.');
    }

    public function render()
    {
        abort_unless(auth()->user()->can('leads.view'), 403);

        $leads = Lead::query()
            ->with(['stage', 'owner', 'source', 'businessUnit', 'duplicateOf'])
            ->when(! $this->includeArchived, fn ($query) => $query->whereNull('archived_at'))
            ->when($this->search, function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($query) use ($term) {
                    $query->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('company_name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('mobile', 'like', $term)
                        ->orWhere('reference', 'like', $term);
                });
            })
            ->when($this->stageId, fn ($query) => $query->where('lead_stage_id', $this->stageId))
            ->when($this->sourceId, fn ($query) => $query->where('lead_source_id', $this->sourceId))
            ->when($this->ownerId, fn ($query) => $query->where('owner_id', $this->ownerId))
            ->when($this->unitId, fn ($query) => $query->where('business_unit_id', $this->unitId))
            ->when($this->priority, fn ($query) => $query->where('priority', $this->priority))
            ->when($this->createdFrom, fn ($query) => $query->whereDate('created_at', '>=', $this->createdFrom))
            ->when($this->createdTo, fn ($query) => $query->whereDate('created_at', '<=', $this->createdTo))
            ->when($this->channel, fn ($query) => $query->where('external_platform', $this->channel))
            ->when($this->campaignBrand === 'pangea', fn ($query) => $query->where('campaign_name', 'like', '%pangea%'))
            ->when($this->campaignBrand === 'pfl', fn ($query) => $query->where('campaign_name', 'like', '%pfl%'))
            ->when($this->campaignId, function ($query) {
                $externalId = MetaCampaign::query()->whereKey($this->campaignId)->value('external_id');
                $query->where('campaign_external_id', $externalId ?: '0');
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.leads.index', [
            'leads' => $leads,
            'stages' => LeadStage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'owners' => User::query()->where('is_active', true)
                ->when(! auth()->user()->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', auth()->user()->business_unit_id))
                ->orderBy('name')->get(),
            'units' => auth()->user()->canAccessAllUnits() ? BusinessUnit::query()->orderBy('name')->get() : collect(),
            'campaigns' => MetaCampaign::query()
                ->when(! auth()->user()->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', auth()->user()->business_unit_id))
                ->orderBy('name')
                ->get(),
        ])->layout('components.layouts.app');
    }
}
