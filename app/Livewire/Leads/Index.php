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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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

    public string $bulkSourceId = '';

    public string $bulkUnitId = '';

    public string $bulkCampaign = '';

    public string $bulkPriority = '';

    public string $bulkMessage = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'stageId', 'sourceId', 'ownerId', 'unitId', 'priority', 'createdFrom', 'createdTo', 'includeArchived', 'channel', 'campaignId', 'campaignBrand'], true)) {
            $this->resetPage();
            $this->selected = [];
        }
    }

    public function updatedBulkUnitId(): void
    {
        $this->bulkCampaign = '';
    }

    public function selectAll(): void
    {
        $this->selected = $this->filteredLeadsQuery()
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->all();
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function togglePageSelection(): void
    {
        $pageIds = $this->filteredLeadsQuery()
            ->latest('id')
            ->paginate(15)
            ->pluck('id')
            ->map(fn ($id): string => (string) $id);

        $selected = collect($this->selected)->map(fn ($id): string => (string) $id);
        $this->selected = $pageIds->every(fn (string $id): bool => $selected->contains($id))
            ? $selected->reject(fn (string $id): bool => $pageIds->contains($id))->values()->all()
            : $selected->merge($pageIds)->unique()->values()->all();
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

    public function bulkUpdate(LeadService $leads): void
    {
        try {
            $count = $leads->bulkUpdate(auth()->user(), $this->selected, [
                'owner_id' => $this->assignTo,
                'source_id' => $this->bulkSourceId,
                'business_unit_id' => $this->bulkUnitId,
                'campaign_name' => $this->bulkCampaign,
                'priority' => $this->bulkPriority,
                'stage_id' => $this->bulkStageId,
            ]);
        } catch (ValidationException $exception) {
            $this->bulkMessage = (string) collect($exception->errors())->flatten()->first();
            session()->flash('status', $this->bulkMessage);

            return;
        }

        $this->selected = [];
        $this->reset('assignTo', 'bulkSourceId', 'bulkUnitId', 'bulkCampaign', 'bulkPriority', 'bulkStageId');
        $this->bulkMessage = $count.' lead(s) updated.';
        session()->flash('status', $this->bulkMessage);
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

        $leads = $this->filteredLeadsQuery()
            ->with(['stage', 'owner', 'source', 'businessUnit', 'duplicateOf'])
            ->latest('id')
            ->paginate(15);

        $pageIds = $leads->pluck('id')->map(fn ($id): string => (string) $id);
        $selected = collect($this->selected)->map(fn ($id): string => (string) $id);

        return view('livewire.leads.index', [
            'leads' => $leads,
            'pageSelected' => $pageIds->isNotEmpty() && $pageIds->every(fn (string $id): bool => $selected->contains($id)),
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
            'bulkCampaigns' => $this->campaignNames(),
        ])->layout('components.layouts.app');
    }

    private function filteredLeadsQuery(): Builder
    {
        return Lead::query()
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
            });
    }

    /**
     * @return Collection<int, string>
     */
    private function campaignNames()
    {
        $fromMeta = MetaCampaign::query()
            ->when(! auth()->user()->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', auth()->user()->business_unit_id))
            ->pluck('name');

        $fromLeads = Lead::query()
            ->whereNotNull('campaign_name')
            ->where('campaign_name', '!=', '')
            ->distinct()
            ->pluck('campaign_name');

        return $fromMeta->merge($fromLeads)
            ->map(fn ($name): string => trim((string) $name))
            ->filter()
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
