<div>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            @if ($record)
                <p class="text-xs font-semibold tracking-wide text-teal-700">{{ $record->reference }} · {{ $record->businessUnit?->code }}</p>
            @endif
            <h1 class="text-2xl font-semibold">{{ $leadId ? 'Edit lead' : 'New lead' }}</h1>
        </div>
        @if ($record)
            <div class="flex flex-wrap gap-2">
                @if ($record->stage?->slug === 'qualified' && ! $record->converted_at)
                    @can('opportunities.create')
                        <a href="{{ route('leads.convert', $record) }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Convert</a>
                    @endcan
                @endif
                @can('archive', $record)
                    <button type="button" wire:click="archive" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Archive</button>
                @endcan
            </div>
        @endif
    </div>
    @if ($record?->duplicateOf)
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Duplicate of
            @can('view', $record->duplicateOf)
                <a class="font-semibold underline" href="{{ route('leads.edit', $record->duplicateOf) }}">{{ $record->duplicateOf->reference }}</a>
            @else
                <span class="font-semibold">{{ $record->duplicateOf->reference }}</span>
            @endcan
        </p>
    @endif
    @if ($record?->meta_name_flag)
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Campaign name check: {{ $record->meta_name_flag === 'conflict' ? 'the name does not match this business unit' : ($record->meta_name_flag === 'both' ? 'the name contains both Pangea and PFL' : 'the name does not say Pangea or PFL') }}. The lead was still imported from the ad account.</p>
    @endif
    @if ($record?->converted_at)
        <p class="mt-3 rounded-lg bg-teal-50 px-3 py-2 text-sm text-teal-900">Converted {{ $record->converted_at->toDayDateTimeString() }} @if ($record->opportunity) · <a class="underline" href="{{ route('opportunities.edit', $record->opportunity) }}">{{ $record->opportunity->reference }}</a>@endif</p>
    @endif

    @if ($record)
        <div class="mt-4 flex gap-2 overflow-x-auto text-sm">
            @foreach (['overview' => 'Overview', 'timeline' => 'Activity Timeline', 'notes' => 'Notes', 'tasks' => 'Tasks', 'calls' => 'Calls', 'meetings' => 'Meetings', 'emails' => 'Emails', 'documents' => 'Documents', 'history' => 'History'] as $key => $label)
                <button type="button" wire:click="setTab('{{ $key }}')" class="rounded-full px-3 py-1 {{ $tab === $key ? 'bg-slate-900 text-white' : 'bg-white text-slate-600' }}">{{ $label }}</button>
            @endforeach
        </div>
    @endif

    @if (! $record || $tab === 'overview')
        <form wire:submit="save" class="mt-6 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
            <fieldset class="contents" @disabled(! $canEdit)>
                <x-field label="First name" name="lead.first_name"><input wire:model="lead.first_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Last name" name="lead.last_name"><input wire:model="lead.last_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Company" name="lead.company_name"><input wire:model="lead.company_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Email" name="lead.email"><input wire:model="lead.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Mobile" name="lead.mobile"><input wire:model="lead.mobile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Alternate mobile" name="lead.alternate_mobile"><input wire:model="lead.alternate_mobile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Country" name="lead.country"><input wire:model="lead.country" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="State" name="lead.state"><input wire:model="lead.state" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="City" name="lead.city"><input wire:model="lead.city" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Job title" name="lead.job_title"><input wire:model="lead.job_title" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Address" name="lead.address"><input wire:model="lead.address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Source" name="lead.lead_source_id"><select wire:model="lead.lead_source_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($sources as $source)<option value="{{ $source->id }}">{{ $source->name }}</option>@endforeach</select></x-field>
                <x-field label="Campaign" name="lead.lead_campaign"><input wire:model="lead.lead_campaign" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                @if ($units->isNotEmpty())
                    <x-field label="Business unit" name="lead.business_unit_id"><select wire:model="lead.business_unit_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></x-field>
                @endif
                <x-field label="Assigned to" name="lead.owner_id">
                    <select wire:model="lead.owner_id" @disabled($lockedOwner) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach</select>
                </x-field>
                <x-field label="Stage" name="lead.lead_stage_id"><select wire:model="lead.lead_stage_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($stages as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select></x-field>
                <x-field label="Priority" name="lead.priority"><select wire:model="lead.priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach (['low','medium','high','urgent'] as $item)<option value="{{ $item }}">{{ ucfirst($item) }}</option>@endforeach</select></x-field>
                <x-field label="Industry" name="lead.industry_id"><select wire:model="lead.industry_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($industries as $industry)<option value="{{ $industry->id }}">{{ $industry->name }}</option>@endforeach</select></x-field>
                <x-field label="Interested brand" name="lead.interested_brand"><input wire:model="lead.interested_brand" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Expected investment" name="lead.expected_investment"><input wire:model="lead.expected_investment" type="number" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <x-field label="Next follow-up" name="lead.next_follow_up_date"><input wire:model="lead.next_follow_up_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
                <div class="md:col-span-2"><x-field label="Will this be your first venture" name="lead.first_venture"><textarea wire:model="lead.first_venture" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
                <div class="md:col-span-2"><x-field label="Description" name="lead.description"><textarea wire:model="lead.description" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
                @foreach ($definitions as $definition)
                    <x-field :label="$definition->name" :name="'custom.'.$definition->id">
                        @if ($definition->type === 'textarea')
                            <textarea wire:model="custom.{{ $definition->id }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        @elseif ($definition->type === 'select')
                            <select wire:model="custom.{{ $definition->id }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($definition->options ?? [] as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</select>
                        @else
                            <input wire:model="custom.{{ $definition->id }}" type="{{ $definition->type === 'number' ? 'number' : ($definition->type === 'date' ? 'date' : 'text') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @endif
                    </x-field>
                @endforeach
                @error('lead.email')
                    <label class="md:col-span-2 flex items-center gap-2 text-sm text-amber-800"><input type="checkbox" wire:model="confirmDuplicate"> I have reviewed the duplicate and still want to save this lead.</label>
                @enderror
            </fieldset>
            <div class="flex flex-wrap gap-2 md:col-span-2">
                @if ($canEdit)
                    <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save lead</button>
                @endif
                @if ($leadId)
                    <x-delete-entry class="px-4 py-2" />
                @endif
            </div>
        </form>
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
                @forelse ($record->documents as $document)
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
                <ul class="mt-3 space-y-2 text-sm">@forelse ($record->statusHistories as $row)<li>{{ $row->from_status ?: 'Created' }} → {{ $row->to_status }} <span class="text-slate-400">{{ $row->created_at->toDayDateTimeString() }} · {{ $row->user?->name }}</span></li>@empty<li class="text-slate-500">No stage history.</li>@endforelse</ul>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Ownership</h2>
                <ul class="mt-3 space-y-2 text-sm">@forelse ($record->ownershipHistories as $row)<li>Assigned to {{ $row->toUser?->name ?? 'unassigned' }} <span class="text-slate-400">{{ $row->created_at->toDayDateTimeString() }}</span></li>@empty<li class="text-slate-500">No ownership history.</li>@endforelse</ul>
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
