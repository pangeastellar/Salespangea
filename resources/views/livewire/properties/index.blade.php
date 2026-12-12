<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Properties</h1>
            <p class="text-sm text-slate-500">Rental properties linked to channel partners.</p>
        </div>
        @can('create', \App\Models\Property::class)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('properties.import') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Import</a>
                <a href="{{ route('properties.create') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">New property</a>
            </div>
        @endcan
    </div>
    <div class="mt-4 grid gap-3 rounded-2xl bg-white p-4 shadow-sm md:grid-cols-4">
        <input wire:model.live.debounce.300ms="search" placeholder="Search name or location" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select wire:model.live="type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">All types</option>
            @foreach ($types as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        <select wire:model.live="floor" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">All floors</option>
            @foreach ($floors as $item)
                <option value="{{ $item }}">{{ $item }}</option>
            @endforeach
        </select>
        <select wire:model.live="agentId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">All agents</option>
            @foreach ($agents as $agent)
                <option value="{{ $agent->id }}">{{ $agent->full_name }}</option>
            @endforeach
        </select>
        @if ($units->isNotEmpty())
            <select wire:model.live="unitId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All units</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                @endforeach
            </select>
        @endif
    </div>
    <div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-3 py-3">#</th>
                    <th class="px-3 py-3">Property</th>
                    <th>Agent</th>
                    <th>Location</th>
                    <th>Type</th>
                    <th>Floor</th>
                    <th>Rent</th>
                    <th>Area</th>
                    <th>Last discussion</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($properties as $property)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-3 tabular-nums text-slate-500">{{ $properties->firstItem() + $loop->index }}</td>
                        <td class="px-3 py-3">
                            <a class="font-medium text-teal-800" href="{{ route('properties.edit', $property) }}">{{ $property->name }}</a>
                            <div class="text-xs text-slate-500">{{ $property->reference }}</div>
                        </td>
                        <td>{{ $property->agent?->full_name }}</td>
                        <td>{{ $property->location }}</td>
                        <td>{{ \App\Models\Property::typeLabel($property->type) }}</td>
                        <td>{{ $property->floor }}</td>
                        <td>{{ number_format((float) $property->rent_asking, 0) }}@if ($property->negotiable) <span class="text-xs text-slate-500">negotiable</span>@endif</td>
                        <td>{{ number_format((float) $property->area_sqft, 0) }} {{ $property->area_unit ? (\App\Models\Property::AREA_UNITS[$property->area_unit] ?? $property->area_unit) : 'sq ft' }}</td>
                        <td class="max-w-xs truncate">{{ $property->latestDiscussion?->body }}</td>
                        <td class="px-3 py-3"><x-delete-entry :id="$property->id" /></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-3 py-8 text-center text-slate-500">No properties yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $properties->links() }}</div>
</div>
