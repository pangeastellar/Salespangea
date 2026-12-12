<?php

namespace App\Livewire\Properties;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Agent;
use App\Models\Document;
use App\Models\Property;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Form extends Component
{
    use DeletesAsSuperAdmin;
    use WithFileUploads;

    public ?int $propertyId = null;

    public array $property = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $pictures = [];

    public mixed $video = null;

    public bool $canEdit = true;

    public string $note = '';

    public function mount($record = null): void
    {
        $record = $record ? Property::query()->findOrFail($record instanceof Property ? $record->id : $record) : null;
        $this->propertyId = $record?->id;
        $actor = auth()->user();

        if ($record) {
            abort_unless($actor->can('view', $record), 403);
            $this->canEdit = $actor->can('update', $record);
            $this->property = $this->formState($record);
        } else {
            abort_unless($actor->can('create', Property::class), 403);
            $this->canEdit = true;
            $agents = $this->catalogAgents();
            $requested = request()->integer('agent');
            $agentId = $requested && $agents->contains('id', $requested)
                ? $requested
                : ($agents->count() === 1 ? $agents->first()->id : '');
            $this->property = [
                'agent_id' => $agentId,
                'name' => '', 'location' => '', 'description' => '',
                'type' => '', 'landlord_name' => '', 'floor' => '',
                'area_sqft' => '', 'area_unit' => '', 'rent_asking' => '', 'security_deposit' => '',
                'fitment_period' => '', 'negotiable' => false, 'fire_exit' => false, 'ownership_clear' => false,
                'status' => 'available', 'available_from' => '', 'parking_spaces' => '', 'washrooms' => '',
                'ceiling_height' => '', 'liquor_license' => '', 'google_map_location' => '',
                'property_age' => '', 'capex' => '', 'capex_details' => '', 'property_stage' => '', 'property_front' => '',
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
        abort_unless($record ? $actor->can('update', $record) : $actor->can('create', Property::class), 403);
        $this->blankOptionalFields();

        $this->validate([
            'property.agent_id' => ['required', 'integer', Rule::exists(Agent::class, 'id')],
            'property.name' => 'required|string|max:255',
            'property.location' => 'required|string|max:255',
            'property.description' => 'nullable|string|max:5000',
            'property.type' => ['required', Rule::in($this->allowed(Property::TYPES, $record?->type))],
            'property.landlord_name' => 'nullable|string|max:255',
            'property.floor' => ['required', Rule::in(Property::floors())],
            'property.area_sqft' => 'required|numeric|min:0',
            'property.area_unit' => ['nullable', Rule::in(array_keys(Property::AREA_UNITS))],
            'property.rent_asking' => 'required|numeric|min:0',
            'property.security_deposit' => ['nullable', Rule::in($this->allowed(Property::months(), $record?->security_deposit))],
            'property.fitment_period' => ['nullable', Rule::in(array_keys(Property::months()))],
            'property.negotiable' => 'boolean',
            'property.fire_exit' => 'boolean',
            'property.ownership_clear' => 'boolean',
            'property.status' => ['required', Rule::in(array_keys(Property::STATUSES))],
            'property.available_from' => 'nullable|date',
            'property.parking_spaces' => ['nullable', Rule::in($this->allowed(Property::YES_NO, $record?->parking_spaces))],
            'property.washrooms' => 'nullable|integer|min:0|max:1000',
            'property.ceiling_height' => 'nullable|string|max:100',
            'property.liquor_license' => ['nullable', Rule::in(array_keys(Property::YES_NO))],
            'property.google_map_location' => 'nullable|url|max:2000',
            'property.property_age' => ['nullable', Rule::in($this->allowed(Property::ages(), $record?->property_age))],
            'property.capex' => ['nullable', Rule::in(array_keys(Property::YES_NO))],
            'property.capex_details' => 'required_if:property.capex,yes|nullable|string|max:5000',
            'property.property_stage' => ['nullable', Rule::in(array_keys(Property::STAGES))],
            'property.property_front' => 'nullable|string|max:255',
            'pictures' => 'array|max:12',
            'pictures.*' => 'image|mimes:jpeg,jpg,png,webp|max:5120',
            'video' => 'nullable|file|mimes:mp4,webm,mov|max:51200',
        ], [
            'video.uploaded' => 'The video could not be uploaded. Use an MP4, WebM, or MOV file up to 50MB.',
            'video.max' => 'The video may not be larger than 50MB.',
            'video.mimes' => 'The video must be an MP4, WebM, or MOV file.',
        ]);

        $agent = Agent::query()->findOrFail($this->property['agent_id']);
        $capex = $this->blankToNull($this->property['capex'] ?? null);

        $payload = [
            'agent_id' => $agent->id,
            'business_unit_id' => $agent->business_unit_id,
            'owner_id' => $agent->owner_id,
            'name' => trim($this->property['name']),
            'location' => trim($this->property['location']),
            'description' => $this->blankToNull($this->property['description'] ?? null),
            'type' => $this->property['type'],
            'landlord_name' => $this->blankToNull($this->property['landlord_name'] ?? null),
            'floor' => $this->property['floor'],
            'area_sqft' => $this->property['area_sqft'],
            'area_unit' => $this->blankToNull($this->property['area_unit'] ?? null),
            'rent_asking' => $this->property['rent_asking'],
            'security_deposit' => $this->blankToNull($this->property['security_deposit'] ?? null),
            'fitment_period' => $this->blankToNull($this->property['fitment_period'] ?? null),
            'negotiable' => (bool) $this->property['negotiable'],
            'fire_exit' => (bool) $this->property['fire_exit'],
            'ownership_clear' => (bool) $this->property['ownership_clear'],
            'status' => $this->property['status'],
            'available_from' => $this->blankToNull($this->property['available_from'] ?? null),
            'parking_spaces' => $this->blankToNull($this->property['parking_spaces'] ?? null),
            'washrooms' => $this->blankToNull($this->property['washrooms'] ?? null),
            'ceiling_height' => $this->blankToNull($this->property['ceiling_height'] ?? null),
            'liquor_license' => $this->blankToNull($this->property['liquor_license'] ?? null),
            'google_map_location' => $this->blankToNull($this->property['google_map_location'] ?? null),
            'property_age' => $this->blankToNull($this->property['property_age'] ?? null),
            'capex' => $capex,
            'capex_details' => $capex === 'yes' ? $this->blankToNull($this->property['capex_details'] ?? null) : null,
            'property_stage' => $this->blankToNull($this->property['property_stage'] ?? null),
            'property_front' => $this->blankToNull($this->property['property_front'] ?? null),
        ];

        if ($record) {
            $record->update($payload);
            $saved = $record;
        } else {
            $saved = Property::query()->create($payload);
        }

        $this->storeUploads($saved);
        session()->flash('status', 'Property saved.');

        return redirect()->route('properties.edit', $saved);
    }

    public function addNote(): void
    {
        $record = Property::query()->findOrFail($this->propertyId);
        abort_unless(auth()->user()->can('update', $record), 403);
        $this->validate(['note' => 'required|string|max:5000']);
        $record->discussions()->create([
            'user_id' => auth()->id(),
            'body' => trim($this->note),
        ]);
        $this->note = '';
        session()->flash('status', 'Discussion saved.');
    }

    public function deleteEntry()
    {
        $property = Property::query()->findOrFail($this->propertyId);
        if (! $this->deleteModel($property)) {
            return null;
        }
        session()->flash('status', 'Property removed.');

        return redirect()->route('properties.index');
    }

    public function render()
    {
        $record = $this->propertyId ? Property::query()->with(['documents', 'discussions.user'])->find($this->propertyId) : null;

        return view('livewire.properties.form', [
            'record' => $record,
            'lastDiscussion' => $record?->discussions->first(),
            'types' => $this->withCurrent(Property::TYPES, $this->property['type'] ?? null, Property::LEGACY_TYPES),
            'statuses' => Property::STATUSES,
            'floors' => Property::floors(),
            'months' => $this->withCurrent(Property::months(), $this->property['security_deposit'] ?? null),
            'fitmentMonths' => Property::months(),
            'ages' => $this->withCurrent(Property::ages(), $this->property['property_age'] ?? null, Property::months()),
            'yesNo' => Property::YES_NO,
            'parkingOptions' => $this->withCurrent(Property::YES_NO, $this->property['parking_spaces'] ?? null),
            'stages' => Property::STAGES,
            'areaUnits' => Property::AREA_UNITS,
            'agents' => $this->catalogAgents(),
            'existingDocuments' => $record?->documents ?? collect(),
        ])->layout('components.layouts.app', ['title' => $this->propertyId ? 'Edit property' : 'New property']);
    }

    /**
     * @return Collection<int, Agent>
     */
    private function catalogAgents()
    {
        return Agent::query()->orderBy('first_name')->orderBy('last_name')->get();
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
            'description' => $record->description ?? '',
            'type' => $record->type,
            'landlord_name' => $record->landlord_name ?? '',
            'floor' => $record->floor,
            'area_sqft' => $record->area_sqft,
            'area_unit' => $record->area_unit ?? '',
            'rent_asking' => $record->rent_asking,
            'security_deposit' => $record->security_deposit ?? '',
            'fitment_period' => $record->fitment_period ?? '',
            'negotiable' => $record->negotiable,
            'fire_exit' => $record->fire_exit,
            'ownership_clear' => $record->ownership_clear,
            'status' => $record->status,
            'available_from' => $record->available_from?->toDateString() ?? '',
            'parking_spaces' => $record->parking_spaces ?? '',
            'washrooms' => $record->washrooms ?? '',
            'ceiling_height' => $record->ceiling_height ?? '',
            'liquor_license' => $record->liquor_license ?? '',
            'google_map_location' => $record->google_map_location ?? '',
            'property_age' => $record->property_age ?? '',
            'capex' => $record->capex ?? '',
            'capex_details' => $record->capex_details ?? '',
            'property_stage' => $record->property_stage ?? '',
            'property_front' => $record->property_front ?? '',
        ];
    }

    /**
     * @param  array<string, string>  $choices
     * @return list<string>
     */
    private function allowed(array $choices, mixed $current): array
    {
        $keys = array_keys($choices);
        $current = $this->blankToNull($current);

        if ($current !== null && ! in_array($current, $keys, true)) {
            $keys[] = $current;
        }

        return $keys;
    }

    /**
     * @param  array<string, string>  $choices
     * @param  array<string, string>  $legacy
     * @return array<string, string>
     */
    private function withCurrent(array $choices, mixed $current, array $legacy = []): array
    {
        $current = $this->blankToNull($current);

        if ($current !== null && ! array_key_exists($current, $choices)) {
            return [$current => ($legacy[$current] ?? $current)] + $choices;
        }

        return $choices;
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function blankOptionalFields(): void
    {
        foreach ([
            'description', 'landlord_name', 'area_unit', 'security_deposit', 'fitment_period',
            'available_from', 'parking_spaces', 'washrooms', 'ceiling_height', 'liquor_license',
            'google_map_location', 'property_age', 'capex', 'capex_details', 'property_stage', 'property_front',
        ] as $key) {
            if (array_key_exists($key, $this->property) && $this->property[$key] === '') {
                $this->property[$key] = null;
            }
        }
    }
}
