<?php

namespace App\Livewire\Agents;

use App\Models\Agent;
use Livewire\Component;

class Show extends Component
{
    public Agent $agent;

    public function mount(Agent $agent): void
    {
        $this->agent = Agent::query()->with(['owner', 'businessUnit', 'properties'])->findOrFail($agent->id);
        $this->authorize('view', $this->agent);
    }

    public function delete()
    {
        $this->authorize('delete', $this->agent);
        $this->agent->properties()->get()->each->delete();
        $this->agent->delete();
        session()->flash('status', 'Agent removed.');

        return redirect()->route('agents.index');
    }

    public function render()
    {
        return view('livewire.agents.show')->layout('components.layouts.app', ['title' => $this->agent->full_name]);
    }
}
