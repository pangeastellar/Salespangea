<div>
    <p class="text-xs font-semibold text-teal-700">{{ $opportunity->reference }} · {{ $opportunity->businessUnit?->code }}</p>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">{{ $opportunity->name }}</h1>
            <p class="text-sm text-slate-500">{{ $opportunity->stage?->name }} · {{ number_format((float) $opportunity->deal_value, 0) }} · {{ $opportunity->probability }}% weighted {{ number_format($opportunity->weightedValue(), 0) }}</p>
        </div>
        @can('update', $opportunity)<a href="{{ route('opportunities.edit', $opportunity) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Edit</a>@endcan
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl bg-white p-5 text-sm shadow-sm">
            <p>Account: @if($opportunity->account)<a class="text-teal-800" href="{{ route('accounts.show', $opportunity->account) }}">{{ $opportunity->account->name }}</a>@endif</p>
            <p>Contact: {{ $opportunity->contact?->full_name }}</p>
            <p>Assigned to: {{ $opportunity->owner?->name }}</p>
            <p>Manager: {{ $opportunity->salesManager?->name }}</p>
            <p>Product: {{ $opportunity->product }}</p>
            <p>Close: {{ optional($opportunity->expected_close_date)->toFormattedDateString() }}</p>
            @if ($opportunity->lead)<p>Original lead: <a class="text-teal-800" href="{{ route('leads.show', $opportunity->lead) }}">{{ $opportunity->lead->reference }}</a></p>@endif
            @if ($opportunity->lost_reason)<p>Lost reason: {{ $opportunity->lost_reason }}</p>@endif
            <p class="mt-2 text-slate-600">{{ $opportunity->description }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="font-semibold">Timeline</h2>
            <ul class="mt-3 space-y-3 text-sm">
                @forelse ($opportunity->activities as $item)
                    <li class="border-b border-slate-100 pb-2">
                        <span class="font-medium">{{ $item->subject }}</span>
                        <span class="text-slate-400">{{ $item->type?->name }} · {{ $item->activity_date->toFormattedDateString() }}</span>
                        <p>{{ $item->description }}</p>
                        @if (! $item->completed_at)<button wire:click="complete({{ $item->id }})" class="text-xs font-semibold text-teal-700">Mark complete</button>@endif
                    </li>
                @empty
                    <li class="text-slate-500">No activity yet. Lead history stays on the original lead.</li>
                @endforelse
            </ul>
            @can('activities.create')
                <form wire:submit="saveActivity" class="mt-4 grid gap-2 md:grid-cols-2">
                    <select wire:model="activity.activity_type_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select>
                    <input wire:model="activity.subject" placeholder="Subject" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <textarea wire:model="activity.description" class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm" rows="2"></textarea>
                    <input wire:model="activity.next_follow_up_date" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg bg-teal-700 px-3 py-2 text-sm text-white">Add activity</button>
                </form>
            @endcan
            <form wire:submit="saveDocument" class="mt-4 flex items-center gap-2">
                <input type="file" wire:model="upload">
                <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Upload proposal</button>
            </form>
            <ul class="mt-2 text-sm">@foreach ($opportunity->documents as $document)<li><a class="text-teal-800" href="{{ route('documents.download', $document) }}">{{ $document->original_name }}</a></li>@endforeach</ul>
            <h3 class="mt-4 font-semibold">Stage history</h3>
            <ul class="mt-2 text-sm">@foreach ($opportunity->statusHistories as $row)<li>{{ $row->from_status ?: 'Created' }} → {{ $row->to_status }}</li>@endforeach</ul>
        </div>
    </div>
</div>
