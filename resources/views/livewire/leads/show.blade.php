<div>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold tracking-wide text-teal-700">{{ $lead->reference }} · {{ $lead->businessUnit?->code }}</p>
            <h1 class="text-2xl font-semibold">{{ $lead->full_name }}</h1>
            <p class="text-sm text-slate-500">{{ $lead->company_name }} · {{ $lead->stage?->name }} · {{ ucfirst($lead->priority) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($lead->stage?->slug === 'qualified' && ! $lead->converted_at)
                @can('opportunities.create')
                    <a href="{{ route('leads.convert', $lead) }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Convert</a>
                @endcan
            @endif
            @can('update', $lead)
                <a href="{{ route('leads.edit', $lead) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Edit</a>
            @endcan
            @can('archive', $lead)
                <button wire:click="archive" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Archive</button>
            @endcan
            @if (auth()->user()->hasRole('Super Admin') && ! $lead->opportunity_id)
                <button wire:click="deleteLead" class="rounded-lg border border-red-200 px-4 py-2 text-sm text-red-700">Delete</button>
            @endif
        </div>
    </div>
    @if ($lead->duplicateOf)
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Duplicate of
            @can('view', $lead->duplicateOf)
                <a class="font-semibold underline" href="{{ route('leads.show', $lead->duplicateOf) }}">{{ $lead->duplicateOf->reference }}</a>
            @else
                <span class="font-semibold">{{ $lead->duplicateOf->reference }}</span>
            @endcan
        </p>
    @endif
    @if ($lead->meta_name_flag)
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Campaign name check: {{ $lead->meta_name_flag === 'conflict' ? 'the name does not match this business unit' : ($lead->meta_name_flag === 'both' ? 'the name contains both Pangea and PFL' : 'the name does not say Pangea or PFL') }}. The lead was still imported from the ad account.</p>
    @endif
    @if ($lead->converted_at)
        <p class="mt-3 rounded-lg bg-teal-50 px-3 py-2 text-sm text-teal-900">Converted {{ $lead->converted_at->toDayDateTimeString() }} @if ($lead->opportunity) · <a class="underline" href="{{ route('opportunities.show', $lead->opportunity) }}">{{ $lead->opportunity->reference }}</a>@endif</p>
    @endif
    <div class="mt-4 flex gap-2 overflow-x-auto text-sm">
        @foreach (['overview' => 'Overview', 'timeline' => 'Activity Timeline', 'notes' => 'Notes', 'tasks' => 'Tasks', 'calls' => 'Calls', 'meetings' => 'Meetings', 'emails' => 'Emails', 'documents' => 'Documents', 'history' => 'History'] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')" class="rounded-full px-3 py-1 {{ $tab === $key ? 'bg-slate-900 text-white' : 'bg-white text-slate-600' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'overview')
        <div class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
            @foreach ([
                'Email' => $lead->email, 'Mobile' => $lead->mobile, 'Alternate' => $lead->alternate_mobile,
                'Assigned to' => $lead->owner?->name, 'Source' => $lead->source?->name, 'Campaign' => $lead->campaign_name ?: $lead->lead_campaign,
                'Channel' => $lead->external_platform === 'facebook' ? 'Facebook' : ($lead->external_platform === 'instagram' ? 'Instagram' : null),
                'Ad set' => $lead->ad_set_name, 'Job title' => $lead->job_title,
                'Industry' => $lead->industry?->name, 'Brand' => $lead->interested_brand,
                'Investment' => $lead->expected_investment, 'City' => trim($lead->city.' '.$lead->state.' '.$lead->country),
                'First venture' => $lead->first_venture,
                'Next follow-up' => optional($lead->next_follow_up_date)->toFormattedDateString(),
                'Created' => $lead->created_at->toDayDateTimeString(), 'Last activity' => optional($lead->last_activity_at)->toDayDateTimeString(),
            ] as $label => $value)
                <div><p class="text-xs uppercase tracking-wide text-slate-400">{{ $label }}</p><p>{{ $value ?: '—' }}</p></div>
            @endforeach
            <div class="md:col-span-2"><p class="text-xs uppercase tracking-wide text-slate-400">Description</p><p class="whitespace-pre-line">{{ $lead->description ?: '—' }}</p></div>
            @foreach ($definitions as $definition)
                <div><p class="text-xs uppercase tracking-wide text-slate-400">{{ $definition->name }}</p><p>{{ $customValues[$definition->id] ?? '—' }}</p></div>
            @endforeach
        </div>
    @elseif ($tab === 'documents')
        <div class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
            @can('create', App\Models\Document::class)
                <form wire:submit="saveDocument" class="flex flex-wrap items-center gap-3">
                    <input type="file" wire:model="upload">
                    <button class="rounded-lg bg-teal-700 px-3 py-2 text-sm text-white">Upload</button>
                    @error('upload') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                </form>
            @endcan
            <ul class="mt-4 divide-y text-sm">
                @forelse ($lead->documents as $document)
                    <li class="flex justify-between py-2"><a class="text-teal-800" href="{{ route('documents.download', $document) }}">{{ $document->original_name }}</a><span class="text-slate-400">{{ $document->created_at->toFormattedDateString() }}</span></li>
                @empty
                    <li class="py-2 text-slate-500">No documents yet.</li>
                @endforelse
            </ul>
        </div>
    @elseif ($tab === 'history')
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Stage changes</h2>
                <ul class="mt-3 space-y-2 text-sm">@forelse ($lead->statusHistories as $row)<li>{{ $row->from_status ?: 'Created' }} → {{ $row->to_status }} <span class="text-slate-400">{{ $row->created_at->toDayDateTimeString() }} · {{ $row->user?->name }}</span></li>@empty<li class="text-slate-500">No stage history.</li>@endforelse</ul>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Ownership</h2>
                <ul class="mt-3 space-y-2 text-sm">@forelse ($lead->ownershipHistories as $row)<li>Assigned to {{ $row->toUser?->name ?? 'unassigned' }} <span class="text-slate-400">{{ $row->created_at->toDayDateTimeString() }}</span></li>@empty<li class="text-slate-500">No ownership history.</li>@endforelse</ul>
            </div>
        </div>
    @else
        <div class="mt-4 grid gap-4 lg:grid-cols-[1fr_320px]">
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <ul class="space-y-4">
                    @forelse ($visibleActivities as $item)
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
                        <li class="text-sm text-slate-500">No activity in this tab yet.</li>
                    @endforelse
                </ul>
            </div>
            @can('activities.create')
                <form wire:submit="saveActivity" class="h-fit space-y-3 rounded-2xl bg-white p-5 shadow-sm">
                    <h2 class="font-semibold">Log activity</h2>
                    <select wire:model="activity.activity_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select>
                    <input wire:model="activity.subject" placeholder="Subject" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('activity.subject') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <textarea wire:model="activity.description" rows="3" placeholder="Notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <input wire:model="activity.activity_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <div class="grid grid-cols-2 gap-2">
                        <input wire:model="activity.start_time" type="time" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input wire:model="activity.end_time" type="time" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <select wire:model="activity.assigned_to" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select>
                    <input wire:model="activity.outcome" placeholder="Outcome" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input wire:model="activity.next_follow_up_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="activity.completed"> Mark complete</label>
                    <button class="w-full rounded-lg bg-teal-700 px-3 py-2 text-sm font-semibold text-white">Save activity</button>
                </form>
            @endcan
        </div>
    @endif
</div>
