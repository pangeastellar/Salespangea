<div>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold text-teal-700">{{ $agent->reference }} · {{ $agent->businessUnit?->code }}</p>
            <h1 class="text-2xl font-semibold">{{ $agent->full_name }}</h1>
            <p class="text-sm text-slate-500">{{ $agent->owner?->name }}</p>
        </div>
        <div class="flex gap-2">
            @can('update', $agent)
                <a href="{{ route('agents.edit', $agent) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Edit</a>
            @endcan
            @can('delete', $agent)
                <button wire:click="delete" wire:confirm="Remove this agent?" class="rounded-lg border border-red-300 px-4 py-2 text-sm text-red-700">Delete</button>
            @endcan
        </div>
    </div>
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <div class="rounded-2xl bg-white p-5 text-sm shadow-sm space-y-2">
            <p><span class="text-slate-500">Phone</span><br>{{ $agent->phone }}</p>
            <p><span class="text-slate-500">Email</span><br>{{ $agent->email ?: '—' }}</p>
            <p><span class="text-slate-500">Office address</span><br>{{ $agent->office_address ?: '—' }}</p>
            <p><span class="text-slate-500">State and city</span><br>{{ $agent->city }}, {{ $agent->state }}@if ($agent->city_is_other) <span class="text-slate-500">(other)</span>@endif</p>
            <p><span class="text-slate-500">Work location</span><br>{{ $agent->work_location ?: '—' }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 text-sm shadow-sm space-y-2">
            <p><span class="text-slate-500">LinkedIn</span><br>@if ($agent->linkedin_url)<a class="text-teal-800" href="{{ $agent->linkedin_url }}" target="_blank" rel="noopener">{{ $agent->linkedin_url }}</a>@else — @endif</p>
            <p><span class="text-slate-500">Instagram</span><br>@if ($agent->instagram_url)<a class="text-teal-800" href="{{ $agent->instagram_url }}" target="_blank" rel="noopener">{{ $agent->instagram_url }}</a>@else — @endif</p>
            <p><span class="text-slate-500">Facebook</span><br>@if ($agent->facebook_url)<a class="text-teal-800" href="{{ $agent->facebook_url }}" target="_blank" rel="noopener">{{ $agent->facebook_url }}</a>@else — @endif</p>
            <p><span class="text-slate-500">X</span><br>@if ($agent->twitter_url)<a class="text-teal-800" href="{{ $agent->twitter_url }}" target="_blank" rel="noopener">{{ $agent->twitter_url }}</a>@else — @endif</p>
            <p><span class="text-slate-500">Description</span><br>{{ $agent->description ?: '—' }}</p>
        </div>
    </div>
    <div class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold">Properties</h2>
            @can('properties.create')
                <a href="{{ route('properties.create', ['agent' => $agent->id]) }}" class="rounded-lg bg-teal-700 px-3 py-2 text-sm font-semibold text-white">Add property</a>
            @endcan
        </div>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse ($agent->properties as $property)
                <li><a class="text-teal-800" href="{{ route('properties.show', $property) }}">{{ $property->name }}</a> <span class="text-slate-500">{{ $property->location }} · {{ $property->floor }}</span></li>
            @empty
                <li class="text-slate-500">No properties linked yet.</li>
            @endforelse
        </ul>
    </div>
</div>
