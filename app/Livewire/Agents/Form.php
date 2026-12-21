<?php

namespace App\Livewire\Agents;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Agent;
use App\Models\BusinessUnit;
use App\Models\User;
use App\Services\IndiaLocationService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    use DeletesAsSuperAdmin;

    public ?int $agentId = null;

    public array $agent = [];

    public bool $canEdit = true;

    public function mount($record = null): void
    {
        $record = $record ? Agent::query()->findOrFail($record instanceof Agent ? $record->id : $record) : null;
        $this->agentId = $record?->id;
        $actor = auth()->user();

        if ($record) {
            abort_unless($actor->can('view', $record), 403);
            $this->canEdit = $actor->can('update', $record);
            $this->agent = $record->only([
                'type', 'first_name', 'last_name', 'email', 'phone', 'office_address', 'state', 'city',
                'description', 'work_location', 'linkedin_url', 'instagram_url', 'facebook_url',
                'twitter_url', 'business_unit_id', 'owner_id',
            ]);
            $this->agent['city_other'] = '';
            if ($record->city_is_other) {
                $this->agent['city_other'] = $record->city;
                $this->agent['city'] = IndiaLocationService::OTHER;
            }
        } else {
            abort_unless($actor->can('create', Agent::class), 403);
            $this->canEdit = true;
            $this->agent = [
                'type' => '', 'first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '',
                'office_address' => '', 'state' => '', 'city' => '', 'city_other' => '',
                'description' => '', 'work_location' => '', 'linkedin_url' => '',
                'instagram_url' => '', 'facebook_url' => '', 'twitter_url' => '',
                'business_unit_id' => $actor->business_unit_id ?: BusinessUnit::query()->value('id'),
                'owner_id' => $actor->id,
            ];
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'agent.state') {
            $this->agent['city'] = '';
            $this->agent['city_other'] = '';
        }
    }

    public function save(IndiaLocationService $locations)
    {
        $actor = auth()->user();
        $record = $this->agentId ? Agent::query()->findOrFail($this->agentId) : null;
        abort_unless($record ? $actor->can('update', $record) : $actor->can('create', Agent::class), 403);

        $states = $locations->states();
        if ($states === []) {
            $this->addError('agent.state', 'States could not be loaded. Try again in a moment.');

            return null;
        }

        $state = (string) ($this->agent['state'] ?? '');
        $cities = $state !== '' ? $locations->cities($state) : [];
        $unitId = (int) ($this->agent['business_unit_id'] ?? 0);

        $this->validate([
            'agent.type' => ['required', 'string', Rule::in(array_keys(Agent::TYPES))],
            'agent.first_name' => 'required|string|max:100',
            'agent.last_name' => 'required|string|max:100',
            'agent.email' => ['nullable', 'email', 'max:255', Rule::unique('agents', 'email')->where('business_unit_id', $unitId)->ignore($this->agentId)],
            'agent.phone' => 'required|string|max:30',
            'agent.office_address' => 'nullable|string|max:500',
            'agent.state' => ['required', 'string', Rule::in($states)],
            'agent.city' => 'required|string|max:120',
            'agent.city_other' => 'nullable|string|max:120',
            'agent.description' => 'nullable|string|max:5000',
            'agent.work_location' => 'nullable|string|max:255',
            'agent.linkedin_url' => 'nullable|url|max:255',
            'agent.instagram_url' => 'nullable|url|max:255',
            'agent.facebook_url' => 'nullable|url|max:255',
            'agent.twitter_url' => 'nullable|url|max:255',
            'agent.business_unit_id' => 'required|integer|exists:business_units,id',
            'agent.owner_id' => 'required|integer|exists:users,id',
        ]);

        $isOther = $this->agent['city'] === IndiaLocationService::OTHER;
        if ($isOther) {
            $this->validate(['agent.city_other' => 'required|string|max:120']);
        } elseif ($cities === []) {
            $this->addError('agent.city', 'Cities could not be loaded. Choose Other and type the city.');

            return null;
        } elseif (! in_array($this->agent['city'], $cities, true)) {
            $this->addError('agent.city', 'Choose a city from the list.');

            return null;
        }

        $email = trim((string) ($this->agent['email'] ?? ''));
        $payload = [
            'type' => $this->agent['type'],
            'first_name' => trim($this->agent['first_name']),
            'last_name' => trim($this->agent['last_name']),
            'email' => $email !== '' ? $email : null,
            'phone' => trim($this->agent['phone']),
            'office_address' => $this->blankToNull($this->agent['office_address'] ?? null),
            'state' => $state,
            'city' => $isOther ? trim($this->agent['city_other']) : $this->agent['city'],
            'city_is_other' => $isOther,
            'country' => 'India',
            'description' => $this->blankToNull($this->agent['description'] ?? null),
            'work_location' => $this->blankToNull($this->agent['work_location'] ?? null),
            'linkedin_url' => $this->blankToNull($this->agent['linkedin_url'] ?? null),
            'instagram_url' => $this->blankToNull($this->agent['instagram_url'] ?? null),
            'facebook_url' => $this->blankToNull($this->agent['facebook_url'] ?? null),
            'twitter_url' => $this->blankToNull($this->agent['twitter_url'] ?? null),
            'business_unit_id' => $unitId,
            'owner_id' => (int) $this->agent['owner_id'],
        ];

        if ($record) {
            $record->update($payload);
            $saved = $record;
        } else {
            $saved = Agent::query()->create($payload);
        }

        session()->flash('status', 'Agent/Owner saved.');

        return redirect()->route('agents.edit', $saved);
    }

    public function deleteEntry()
    {
        $agent = Agent::query()->findOrFail($this->agentId);
        $this->ensureSuperAdmin();
        $this->authorize('delete', $agent);
        $agent->properties()->get()->each->delete();
        if (! $this->deleteModel($agent)) {
            return null;
        }
        session()->flash('status', 'Agent/Owner removed.');

        return redirect()->route('agents.index');
    }

    public function render(IndiaLocationService $locations)
    {
        $state = (string) ($this->agent['state'] ?? '');
        $states = $locations->states();
        $cities = $state !== '' ? $locations->cities($state) : [];
        $unitId = (int) ($this->agent['business_unit_id'] ?? 0);

        $record = $this->agentId ? Agent::query()->with('properties')->find($this->agentId) : null;

        return view('livewire.agents.form', [
            'record' => $record,
            'states' => $states,
            'cities' => $cities,
            'statesUnavailable' => $states === [],
            'citiesUnavailable' => $state !== '' && $cities === [],
            'units' => auth()->user()->canSeeAllAgentsAndProperties() || auth()->user()->canAccessAllUnits()
                ? BusinessUnit::query()->orderBy('name')->get()
                : collect(),
            'owners' => User::query()->where('is_active', true)->when($unitId, fn ($query) => $query->where('business_unit_id', $unitId))->orderBy('name')->get(),
            'types' => Agent::TYPES,
        ])->layout('components.layouts.app', ['title' => $this->agentId ? 'Edit agent/owner' : 'New agent/owner']);
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
