<div>
    <h1 class="text-2xl font-semibold">{{ $propertyId ? 'Edit property' : 'New property' }}</h1>
    <form wire:submit="save" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
        <x-field label="Agent" name="property.agent_id">
            <select wire:model="property.agent_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}">{{ $agent->full_name }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Property name" name="property.name"><input wire:model="property.name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Location" name="property.location"><input wire:model="property.location" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Type" name="property.type">
            <select wire:model="property.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Landlord" name="property.landlord_name"><input wire:model="property.landlord_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Floor" name="property.floor">
            <select wire:model="property.floor" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select</option>
                @foreach ($floors as $item)
                    <option value="{{ $item }}">{{ $item }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Area (sq ft)" name="property.area_sqft"><input wire:model="property.area_sqft" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Asking rent" name="property.rent_asking"><input wire:model="property.rent_asking" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Security deposit" name="property.security_deposit"><input wire:model="property.security_deposit" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Status" name="property.status">
            <select wire:model="property.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Available from" name="property.available_from"><input wire:model="property.available_from" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Parking spaces" name="property.parking_spaces"><input wire:model="property.parking_spaces" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Washrooms" name="property.washrooms"><input wire:model="property.washrooms" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <div class="md:col-span-2 flex flex-wrap gap-6 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="property.negotiable"> Negotiable</label>
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="property.fire_exit"> Fire exit</label>
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="property.ownership_clear"> Ownership is clear</label>
        </div>
        <div class="md:col-span-2"><x-field label="Nearby places" name="property.nearby_places"><textarea wire:model="property.nearby_places" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
        <x-field label="Pictures" name="pictures"><input wire:model="pictures" type="file" accept="image/jpeg,image/png,image/webp" multiple class="w-full text-sm"></x-field>
        <x-field label="Location video" name="video"><input wire:model="video" type="file" accept="video/mp4,video/webm" class="w-full text-sm"></x-field>
        @if ($existingDocuments->isNotEmpty())
            <div class="md:col-span-2 text-sm">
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
        <div class="md:col-span-2"><button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save property</button></div>
    </form>
</div>
