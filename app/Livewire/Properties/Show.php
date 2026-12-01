<?php

namespace App\Livewire\Properties;

use App\Models\Property;
use Livewire\Component;

class Show extends Component
{
    public Property $property;

    public string $note = '';

    public function mount(Property $property): void
    {
        $this->property = Property::query()->with(['agent', 'businessUnit', 'owner', 'documents', 'discussions.user'])->findOrFail($property->id);
        $this->authorize('view', $this->property);
    }

    public function addNote(): void
    {
        $this->authorize('update', $this->property);
        $this->validate(['note' => 'required|string|max:5000']);
        $this->property->discussions()->create([
            'user_id' => auth()->id(),
            'body' => trim($this->note),
        ]);
        $this->note = '';
        $this->property->load('discussions.user');
        session()->flash('status', 'Discussion saved.');
    }

    public function delete()
    {
        $this->authorize('delete', $this->property);
        $this->property->delete();
        session()->flash('status', 'Property removed.');

        return redirect()->route('properties.index');
    }

    public function render()
    {
        return view('livewire.properties.show', [
            'types' => Property::TYPES,
            'statuses' => Property::STATUSES,
            'lastDiscussion' => $this->property->discussions->first(),
        ])->layout('components.layouts.app', ['title' => $this->property->name]);
    }
}
