<?php

namespace App\Livewire\Properties;

use App\Models\Agent;
use App\Models\Document;
use App\Models\Property;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads;

    public ?int $propertyId = null;

    public array $property = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $pictures = [];

    public ?TemporaryUploadedFile $video = null;

    public function mount($record = null): void
    {
        $record = $record ? Property::query()->findOrFail($record instanceof Property ? $record->id : $record) : null;
        $this->propertyId = $record?->id;
        $actor = auth()->user();

        if ($record) {
            abort_unless($actor->can('update', $record), 403);
            $this->property = $this->formState($record);
        } else {
            abort_unless($actor->can('properties.create'), 403);
            $agentId = request()->integer('agent') ?: '';
            $this->property = [
                'agent_id' => $agentId,
                'name' => '', 'location' => '', 'nearby_places' => '',
                'type' => 'commercial', 'landlord_name' => '', 'floor' => '',
                'area_sqft' => '', 'rent_asking' => '', 'security_deposit' => '',
                'negotiable' => false, 'fire_exit' => false, 'ownership_clear' => false,
                'status' => 'available', 'available_from' => '', 'parking_spaces' => '', 'washrooms' => '',
            ];
        }
    }

    public function removeDocument(int $documentId): void
    {
        $record = Property::query()->findOrFail($this->propertyId);
        abort_unless(auth()->user()->can('update', $record), 403);
        $document = $record->documents()->withoutGlobalScopes()->findOrFail($documentId);
        Storage::disk($document->disk)->delete($document->path);
        $document->delete();
    }

    public function save()
    {
        $actor = auth()->user();
        $record = $this->propertyId ? Property::query()->findOrFail($this->propertyId) : null;
        abort_unless($record ? $actor->can('update', $record) : $actor->can('properties.create'), 403);

        $this->validate([
            'property.agent_id' => 'required|integer|exists:agents,id',
            'property.name' => 'required|string|max:255',
            'property.location' => 'required|string|max:255',
            'property.nearby_places' => 'nullable|string|max:5000',
            'property.type' => ['required', Rule::in(array_keys(Property::TYPES))],
            'property.landlord_name' => 'nullable|string|max:255',
            'property.floor' => ['required', Rule::in(Property::floors())],
            'property.area_sqft' => 'required|numeric|min:0',
            'property.rent_asking' => 'required|numeric|min:0',
            'property.security_deposit' => 'nullable|numeric|min:0',
            'property.negotiable' => 'boolean',
            'property.fire_exit' => 'boolean',
            'property.ownership_clear' => 'boolean',
            'property.status' => ['required', Rule::in(array_keys(Property::STATUSES))],
            'property.available_from' => 'nullable|date',
            'property.parking_spaces' => 'nullable|integer|min:0|max:10000',
            'property.washrooms' => 'nullable|integer|min:0|max:1000',
            'pictures' => 'array|max:12',
            'pictures.*' => 'image|mimes:jpeg,jpg,png,webp|max:5120',
            'video' => 'nullable|file|mimetypes:video/mp4,video/webm|max:20480',
        ]);

        $agent = Agent::query()->findOrFail($this->property['agent_id']);

        $payload = [
            'agent_id' => $agent->id,
            'business_unit_id' => $agent->business_unit_id,
            'owner_id' => $agent->owner_id,
            'name' => trim($this->property['name']),
            'location' => trim($this->property['location']),
            'nearby_places' => $this->blankToNull($this->property['nearby_places'] ?? null),
            'type' => $this->property['type'],
            'landlord_name' => $this->blankToNull($this->property['landlord_name'] ?? null),
            'floor' => $this->property['floor'],
            'area_sqft' => $this->property['area_sqft'],
            'rent_asking' => $this->property['rent_asking'],
            'security_deposit' => $this->blankToNull($this->property['security_deposit'] ?? null),
            'negotiable' => (bool) $this->property['negotiable'],
            'fire_exit' => (bool) $this->property['fire_exit'],
            'ownership_clear' => (bool) $this->property['ownership_clear'],
            'status' => $this->property['status'],
            'available_from' => $this->blankToNull($this->property['available_from'] ?? null),
            'parking_spaces' => $this->blankToNull($this->property['parking_spaces'] ?? null),
            'washrooms' => $this->blankToNull($this->property['washrooms'] ?? null),
        ];

        if ($record) {
            $record->update($payload);
            $saved = $record;
        } else {
            $saved = Property::query()->create($payload);
        }

        $this->storeUploads($saved);
        session()->flash('status', 'Property saved.');

        return redirect()->route('properties.show', $saved);
    }

    public function render()
    {
        $record = $this->propertyId ? Property::query()->with('documents')->find($this->propertyId) : null;

        return view('livewire.properties.form', [
            'types' => Property::TYPES,
            'statuses' => Property::STATUSES,
            'floors' => Property::floors(),
            'agents' => Agent::query()->orderBy('first_name')->orderBy('last_name')->get(),
            'existingDocuments' => $record?->documents ?? collect(),
        ])->layout('components.layouts.app', ['title' => $this->propertyId ? 'Edit property' : 'New property']);
    }

    private function storeUploads(Property $property): void
    {
        foreach ($this->pictures as $picture) {
            $this->storeFile($property, $picture);
        }

        if ($this->video) {
            $property->documents()->withoutGlobalScopes()->get()
                ->filter(fn (Document $document): bool => str_starts_with((string) $document->mime, 'video/'))
                ->each(function (Document $document): void {
                    Storage::disk($document->disk)->delete($document->path);
                    $document->delete();
                });
            $this->storeFile($property, $this->video);
        }

        $this->pictures = [];
        $this->video = null;
    }

    private function storeFile(Property $property, TemporaryUploadedFile $file): void
    {
        $path = $file->store('documents', 'local');
        $property->documents()->create([
            'business_unit_id' => $property->business_unit_id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formState(Property $record): array
    {
        return [
            'agent_id' => $record->agent_id,
            'name' => $record->name,
            'location' => $record->location,
            'nearby_places' => $record->nearby_places ?? '',
            'type' => $record->type,
            'landlord_name' => $record->landlord_name ?? '',
            'floor' => $record->floor,
            'area_sqft' => $record->area_sqft,
            'rent_asking' => $record->rent_asking,
            'security_deposit' => $record->security_deposit ?? '',
            'negotiable' => $record->negotiable,
            'fire_exit' => $record->fire_exit,
            'ownership_clear' => $record->ownership_clear,
            'status' => $record->status,
            'available_from' => $record->available_from?->toDateString() ?? '',
            'parking_spaces' => $record->parking_spaces ?? '',
            'washrooms' => $record->washrooms ?? '',
        ];
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
