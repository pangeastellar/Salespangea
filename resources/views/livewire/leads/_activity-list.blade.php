<div class="rounded-2xl bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-semibold">{{ $activityHeading ?? 'Activity' }}</h2>
        @if (! empty($showSeeAll))
            <button type="button" wire:click="setTab('activity')" class="text-sm font-semibold text-teal-700">See all activity</button>
        @endif
    </div>
    <ul class="mt-3 space-y-4">
        @forelse ($listedActivities as $item)
            <li class="border-b border-slate-100 pb-3">
                <div class="flex items-center justify-between gap-3">
                    <p class="font-medium">{{ $item->subject }}</p>
                    <span class="text-xs text-slate-400">{{ $item->type?->name }} · {{ $item->activity_date->toFormattedDateString() }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-600">{{ $item->description }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $item->creator?->name }} @if($item->assignee) · assigned to {{ $item->assignee->name }} @endif @if($item->outcome) · {{ $item->outcome }} @endif</p>
                @if (! $item->completed_at && in_array($item->type?->group, ['task', 'follow_up'], true))
                    <button wire:click="complete({{ $item->id }})" class="mt-2 text-xs font-semibold text-teal-700">Mark complete</button>
                @endif
            </li>
        @empty
            <li class="text-sm text-slate-500">No activity yet.</li>
        @endforelse
    </ul>
</div>
