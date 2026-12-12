<?php

namespace App\Livewire\Properties;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Agent;
use App\Models\BusinessUnit;
use App\Models\Property;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use DeletesAsSuperAdmin;
    use WithPagination;

    public string $search = '';

    public string $type = '';

    public string $floor = '';

    public string $agentId = '';

    public string $unitId = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'type', 'floor', 'agentId', 'unitId'], true)) {
            $this->resetPage();
        }
    }

    public function deleteEntry(int $id): void
    {
        $property = Property::query()->findOrFail($id);
        if ($this->deleteModel($property)) {
            session()->flash('status', 'Property removed.');
        }
    }

    public function render()
    {
        abort_unless(auth()->user()->can('viewAny', Property::class), 403);

        $properties = Property::query()
            ->with(['agent', 'businessUnit', 'latestDiscussion'])
            ->when($this->search, function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('location', 'like', $term)
                        ->orWhere('reference', 'like', $term);
                });
            })
            ->when($this->type, fn ($query) => $query->where('type', $this->type))
            ->when($this->floor, fn ($query) => $query->where('floor', $this->floor))
            ->when($this->agentId, fn ($query) => $query->where('agent_id', $this->agentId))
            ->when($this->unitId, fn ($query) => $query->where('business_unit_id', $this->unitId))
            ->latest('id')
            ->paginate(15);

        return view('livewire.properties.index', [
            'properties' => $properties,
            'types' => Property::TYPES,
            'floors' => Property::floors(),
            'agents' => Agent::query()->orderBy('first_name')->orderBy('last_name')->get(),
            'units' => auth()->user()->canSeeAllAgentsAndProperties() || auth()->user()->canAccessAllUnits()
                ? BusinessUnit::query()->orderBy('name')->get()
                : collect(),
        ])->layout('components.layouts.app', ['title' => 'Properties']);
    }
}
