<div>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold text-teal-700">{{ $property->reference }} · {{ $property->businessUnit?->code }}</p>
            <h1 class="text-2xl font-semibold">{{ $property->name }}</h1>
            <p class="text-sm text-slate-500">
                @if ($property->agent)
                    <a class="text-teal-800" href="{{ route('agents.show', $property->agent) }}">{{ $property->agent->full_name }}</a>
                @endif
                · {{ $types[$property->type] ?? $property->type }} · {{ $statuses[$property->status] ?? $property->status }}
            </p>
        </div>
        <div class="flex gap-2">
            @can('update', $property)
                <a href="{{ route('properties.edit', $property) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Edit</a>
            @endcan
            @can('delete', $property)
                <button wire:click="delete" wire:confirm="Remove this property?" class="rounded-lg border border-red-300 px-4 py-2 text-sm text-red-700">Delete</button>
            @endcan
        </div>
    </div>

    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <div class="space-y-2 rounded-2xl bg-white p-5 text-sm shadow-sm">
            <p><span class="text-slate-500">Location</span><br>{{ $property->location }}</p>
            <p><span class="text-slate-500">Nearby places</span><br>{{ $property->nearby_places ?: '—' }}</p>
            <p><span class="text-slate-500">Floor</span><br>{{ $property->floor }}</p>
            <p><span class="text-slate-500">Area</span><br>{{ number_format((float) $property->area_sqft, 0) }} sq ft</p>
            <p><span class="text-slate-500">Asking rent</span><br>{{ number_format((float) $property->rent_asking, 0) }}@if ($property->negotiable) · Negotiable @endif</p>
            <p><span class="text-slate-500">Security deposit</span><br>{{ $property->security_deposit !== null ? number_format((float) $property->security_deposit, 0) : '—' }}</p>
        </div>
        <div class="space-y-2 rounded-2xl bg-white p-5 text-sm shadow-sm">
            <p><span class="text-slate-500">Landlord</span><br>{{ $property->landlord_name ?: '—' }}</p>
            <p><span class="text-slate-500">Fire exit</span><br>{{ $property->fire_exit ? 'Yes' : 'No' }}</p>
            <p><span class="text-slate-500">Ownership is clear</span><br>{{ $property->ownership_clear ? 'Yes' : 'No' }}</p>
            <p><span class="text-slate-500">Available from</span><br>{{ $property->available_from?->toFormattedDateString() ?: '—' }}</p>
            <p><span class="text-slate-500">Parking</span><br>{{ $property->parking_spaces ?? '—' }}</p>
            <p><span class="text-slate-500">Washrooms</span><br>{{ $property->washrooms ?? '—' }}</p>
        </div>
    </div>

    <div class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Pictures and video</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($property->documents as $document)
                @if (str_starts_with((string) $document->mime, 'image/'))
                    <a href="{{ route('documents.preview', $document) }}" target="_blank"><img src="{{ route('documents.preview', $document) }}" alt="{{ $document->original_name }}" class="h-40 w-full rounded-lg object-cover"></a>
                @elseif (str_starts_with((string) $document->mime, 'video/'))
                    <video class="h-40 w-full rounded-lg bg-slate-900" controls src="{{ route('documents.preview', $document) }}"></video>
                @endif
            @empty
                <p class="text-sm text-slate-500">No pictures or video yet.</p>
            @endforelse
        </div>
    </div>

    <div class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Discussion log</h2>
        @if ($lastDiscussion)
            <p class="mt-2 rounded-lg bg-teal-50 px-3 py-2 text-sm text-teal-900">Last discussion: {{ $lastDiscussion->body }}</p>
        @endif
        <ul class="mt-3 space-y-3 text-sm">
            @forelse ($property->discussions as $discussion)
                <li class="border-t border-slate-100 pt-3">
                    <p>{{ $discussion->body }}</p>
                    <p class="text-xs text-slate-500">{{ $discussion->user?->name ?: 'Unknown' }} · {{ $discussion->created_at->format('d M Y H:i') }}</p>
                </li>
            @empty
                <li class="text-slate-500">No discussions yet.</li>
            @endforelse
        </ul>
        @can('update', $property)
            <form wire:submit="addNote" class="mt-4 space-y-2">
                <textarea wire:model="note" rows="3" placeholder="What was discussed?" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                @error('note')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Add discussion</button>
            </form>
        @endcan
    </div>
</div>
