<div>
    <h1 class="text-2xl font-semibold">{{ $propertyId ? 'Edit property' : 'New property' }}</h1>
    <form wire:submit="save" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm">
        <div class="grid gap-4 md:grid-cols-2">
            <div class="grid content-start gap-4">
                <x-field label="Agent" name="property.agent_id">
                    <select wire:model="property.agent_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}">{{ $agent->full_name }}@if ($agent->phone) · {{ $agent->phone }}@endif</option>
                        @endforeach
                    </select>
                    @if ($agents->isEmpty())
                        <p class="mt-1 text-xs text-amber-800">No agents in your unit yet.
                            @can('create', \App\Models\Agent::class)
                                <a class="font-semibold underline" href="{{ route('agents.create') }}">Create an agent</a>
                                then return here — the list loads automatically.
                            @endcan
                        </p>
                    @elseif (! $propertyId)
                        @can('create', \App\Models\Agent::class)
                            <p class="mt-1 text-xs text-slate-500"><a class="underline" href="{{ route('agents.create') }}">Create another agent</a></p>
                        @endcan
                    @endif
                </x-field>
                <x-field label="Location" name="property.location"><input wire:model="property.location" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Landlord" name="property.landlord_name"><input wire:model="property.landlord_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field label="Total area" name="property.area_sqft"><input wire:model="property.area_sqft" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                    <x-field label="Area unit" name="property.area_unit">
                        <select wire:model="property.area_unit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Select</option>
                            @foreach ($areaUnits as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>
                <x-field label="Security deposit" name="property.security_deposit">
                    <select wire:model="property.security_deposit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($months as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Fitment period" name="property.fitment_period">
                    <select wire:model="property.fitment_period" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($fitmentMonths as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Available from" name="property.available_from"><input wire:model="property.available_from" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Washrooms" name="property.washrooms"><input wire:model="property.washrooms" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Ceiling height" name="property.ceiling_height"><input wire:model="property.ceiling_height" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Liquor license" name="property.liquor_license">
                    <select wire:model="property.liquor_license" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($yesNo as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Property age" name="property.property_age">
                    <select wire:model="property.property_age" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($ages as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Capex" name="property.capex">
                    <select wire:model.live="property.capex" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($yesNo as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                @if (($property['capex'] ?? '') === 'yes')
                    <x-field label="Capex details" name="property.capex_details"><input wire:model="property.capex_details" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                @endif
                <x-field label="Property front/fasad" name="property.property_front"><input wire:model="property.property_front" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
            </div>
            <div class="grid content-start gap-4">
                <x-field label="Property name" name="property.name"><input wire:model="property.name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Property type" name="property.type">
                    <select wire:model="property.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Floor" name="property.floor">
                    <select wire:model="property.floor" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($floors as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Asking rent" name="property.rent_asking"><input wire:model="property.rent_asking" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Status" name="property.status">
                    <select wire:model="property.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Parking space" name="property.parking_spaces">
                    <select wire:model="property.parking_spaces" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($parkingOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Google Map location" name="property.google_map_location"><input wire:model="property.google_map_location" placeholder="https://maps.google.com/..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Property stage" name="property.property_stage">
                    <select wire:model="property.property_stage" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select</option>
                        @foreach ($stages as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
            </div>
        </div>
        <div class="flex flex-wrap gap-6 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="property.negotiable"> Negotiable</label>
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="property.fire_exit"> Fire exit</label>
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="property.ownership_clear"> Ownership is clear</label>
        </div>
        <x-field label="Description" name="property.description"><textarea wire:model="property.description" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field>
        <div class="grid gap-4 md:grid-cols-2">
            <x-field label="Pictures" name="pictures"><input wire:model="pictures" type="file" accept="image/jpeg,image/png,image/webp" multiple class="w-full text-sm"></x-field>
            <x-field label="Location video" name="video">
                <input wire:model="video" type="file" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov" class="w-full text-sm">
                <p class="mt-1 text-xs text-slate-500">MP4, WebM, or MOV up to 50MB.</p>
            </x-field>
        </div>
        @if ($existingDocuments->isNotEmpty())
            <div class="text-sm">
                <p class="font-medium text-slate-700">Saved files</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($existingDocuments as $document)
                        <li class="flex items-center justify-between gap-3">
                            <a class="text-teal-800" href="{{ route('documents.preview', $document) }}" target="_blank">{{ $document->original_name }}</a>
                            <button type="button" wire:click="removeDocument({{ $document->id }})" class="text-red-700">Remove</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="flex flex-wrap gap-2">
            @if ($canEdit)
                <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save property</button>
            @endif
            @if ($propertyId)
                <x-delete-entry class="px-4 py-2" />
            @endif
        </div>
    </form>
    @if ($record)
        <div class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Discussion log</h2>
            @if ($lastDiscussion)
                <p class="mt-2 rounded-lg bg-teal-50 px-3 py-2 text-sm text-teal-900">Last discussion: {{ $lastDiscussion->body }}</p>
            @endif
            <ul class="mt-3 space-y-3 text-sm">
                @forelse ($record->discussions as $discussion)
                    <li class="border-t border-slate-100 pt-3">
                        <p>{{ $discussion->body }}</p>
                        <p class="text-xs text-slate-500">{{ $discussion->user?->name ?: 'Unknown' }} · {{ $discussion->created_at->format('d M Y H:i') }}</p>
                    </li>
                @empty
                    <li class="text-slate-500">No discussions yet.</li>
                @endforelse
            </ul>
            @if ($canEdit)
                <form wire:submit="addNote" class="mt-4 space-y-2">
                    <textarea wire:model="note" rows="3" placeholder="What was discussed?" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @error('note')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Add discussion</button>
                </form>
            @endif
        </div>
    @endif
</div>
