<div>
    <h1 class="text-2xl font-semibold">{{ $agentId ? 'Edit agent/owner' : 'New agent/owner' }}</h1>
    <p class="mt-1 text-sm text-slate-500">Channel partner details. State and city lists are for India.</p>
    @if ($statesUnavailable)
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">States could not be loaded. Try again in a moment.</p>
    @endif
    <form wire:submit="save" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
        <div class="grid gap-4 md:col-span-2 md:grid-cols-3">
            <x-field label="Type" name="agent.type">
                <select wire:model="agent.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Type</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="First name" name="agent.first_name"><input wire:model="agent.first_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
            <x-field label="Last name" name="agent.last_name"><input wire:model="agent.last_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        </div>
        <x-field label="Email" name="agent.email"><input wire:model="agent.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Phone" name="agent.phone"><input wire:model="agent.phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <div class="md:col-span-2"><x-field label="Office address" name="agent.office_address"><textarea wire:model="agent.office_address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
        <x-field label="State" name="agent.state">
            <select wire:model.live="agent.state" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select</option>
                @foreach ($states as $item)
                    <option value="{{ $item }}">{{ $item }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="City" name="agent.city">
            <select wire:model.live="agent.city" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled(($agent['state'] ?? '') === '')>
                <option value="">Select</option>
                @foreach ($cities as $item)
                    <option value="{{ $item }}">{{ $item }}</option>
                @endforeach
                <option value="Other">Other</option>
            </select>
            @if ($citiesUnavailable)
                <span class="mt-1 block text-xs text-amber-700">Cities could not be loaded. Choose Other and type the city.</span>
            @endif
        </x-field>
        @if (($agent['city'] ?? '') === 'Other')
            <x-field label="City name" name="agent.city_other"><input wire:model="agent.city_other" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        @endif
        <x-field label="Work location" name="agent.work_location"><input wire:model="agent.work_location" placeholder="Where this partner works" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="LinkedIn" name="agent.linkedin_url"><input wire:model="agent.linkedin_url" placeholder="https://" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Instagram" name="agent.instagram_url"><input wire:model="agent.instagram_url" placeholder="https://" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Facebook" name="agent.facebook_url"><input wire:model="agent.facebook_url" placeholder="https://" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="X" name="agent.twitter_url"><input wire:model="agent.twitter_url" placeholder="https://" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        @if ($units->isNotEmpty())
            <x-field label="Business unit" name="agent.business_unit_id"><select wire:model.live="agent.business_unit_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></x-field>
        @endif
        <x-field label="Owner" name="agent.owner_id"><select wire:model="agent.owner_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach</select></x-field>
        <div class="md:col-span-2"><x-field label="Description" name="agent.description"><textarea wire:model="agent.description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
        <div class="flex flex-wrap gap-2 md:col-span-2">
            @if ($canEdit)
                <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save</button>
            @endif
            @if ($agentId)
                <x-delete-entry class="px-4 py-2" />
            @endif
        </div>
    </form>
    @if ($record)
        <div class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">Properties</h2>
                @can('create', \App\Models\Property::class)
                    <a href="{{ route('properties.create', ['agent' => $record->id]) }}" class="rounded-lg bg-teal-700 px-3 py-2 text-sm font-semibold text-white">Add property</a>
                @endcan
            </div>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($record->properties as $property)
                    <li><a class="text-teal-800" href="{{ route('properties.edit', $property) }}">{{ $property->name }}</a> <span class="text-slate-500">{{ $property->location }} · {{ $property->floor }}</span></li>
                @empty
                    <li class="text-slate-500">No properties linked yet.</li>
                @endforelse
            </ul>
        </div>
    @endif
</div>
