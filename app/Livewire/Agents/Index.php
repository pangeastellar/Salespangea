<?php

namespace App\Livewire\Agents;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Agent;
use App\Models\BusinessUnit;
use App\Models\User;
use App\Services\IndiaLocationService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use DeletesAsSuperAdmin;
    use WithPagination;

    public string $search = '';

    public string $state = '';

    public string $city = '';

    public string $workLocation = '';

    public string $ownerId = '';

    public string $unitId = '';

    public function updated(string $property): void
    {
        if ($property === 'state') {
            $this->city = '';
        }

        if (in_array($property, ['search', 'state', 'city', 'workLocation', 'ownerId', 'unitId'], true)) {
            $this->resetPage();
        }
    }

    public function deleteEntry(int $id): void
    {
        $agent = Agent::query()->findOrFail($id);
        $this->ensureSuperAdmin();
        $this->authorize('delete', $agent);
        $agent->properties()->get()->each->delete();
        if ($this->deleteModel($agent)) {
            session()->flash('status', 'Agent/Owner removed.');
        }
    }

    public function render(IndiaLocationService $locations)
    {
        abort_unless(auth()->user()->can('viewAny', Agent::class), 403);

        $states = $locations->states();
        $savedStates = Agent::query()->whereNotNull('state')->distinct()->orderBy('state')->pluck('state');
        $stateOptions = collect($states)->merge($savedStates)->unique()->sort()->values();

        $cityOptions = collect();
        if ($this->state !== '') {
            $savedCities = Agent::query()
                ->where('state', $this->state)
                ->whereNotNull('city')
                ->distinct()
                ->pluck('city');
            $cityOptions = collect($locations->cities($this->state))
                ->merge($savedCities)
                ->unique()
                ->sort()
                ->values();
        }

        $agents = Agent::query()
            ->with(['owner', 'businessUnit'])
            ->when($this->search, function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($query) use ($term) {
                    $query->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('reference', 'like', $term);
                });
            })
            ->when($this->state, fn ($query) => $query->where('state', $this->state))
            ->when($this->state !== '' && $this->city !== '', fn ($query) => $query->where('city', $this->city))
            ->when($this->workLocation, fn ($query) => $query->where('work_location', 'like', '%'.$this->workLocation.'%'))
            ->when($this->ownerId, fn ($query) => $query->where('owner_id', $this->ownerId))
            ->when($this->unitId, fn ($query) => $query->where('business_unit_id', $this->unitId))
            ->latest('id')
            ->paginate(15);

        return view('livewire.agents.index', [
            'agents' => $agents,
            'states' => $stateOptions,
            'cities' => $cityOptions,
            'owners' => User::query()->where('is_active', true)
                ->when(
                    ! auth()->user()->canSeeAllAgentsAndProperties() && ! auth()->user()->canAccessAllUnits(),
                    fn ($query) => $query->where('business_unit_id', auth()->user()->business_unit_id)
                )
                ->orderBy('name')
                ->get(),
            'units' => auth()->user()->canSeeAllAgentsAndProperties() || auth()->user()->canAccessAllUnits()
                ? BusinessUnit::query()->orderBy('name')->get()
                : collect(),
        ])->layout('components.layouts.app', ['title' => 'Agent/Owner']);
    }
}
