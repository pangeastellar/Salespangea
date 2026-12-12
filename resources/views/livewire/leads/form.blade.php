<div>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            @if ($record)
                <p class="text-xs font-semibold tracking-wide text-teal-700">{{ $record->reference }} · {{ $record->businessUnit?->code }}</p>
            @endif
            <h1 class="text-2xl font-semibold">{{ $leadId ? 'Edit lead' : 'New lead' }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($canEdit)
                <button type="submit" form="lead-form" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save lead</button>
            @endif
            @if ($record)
                @if ($record->stage?->slug === 'qualified' && ! $record->converted_at)
                    @can('opportunities.create')
                        <a href="{{ route('leads.convert', $record) }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Convert</a>
                    @endcan
                @endif
                @if ($canEdit && $record->stage?->slug !== 'disqualified')
                    <button type="button" wire:click="disqualify" wire:confirm="Disqualify this lead from the pipeline?" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Disqualify lead</button>
                @endif
                @can('archive', $record)
                    <button type="button" wire:click="archive" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Archive</button>
                @endcan
            @endif
        </div>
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
    @if ($record?->stage?->slug === 'disqualified')
        <p class="mt-3 rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-800">This lead is disqualified. Choose a pipeline stage tab to put it back in the pipeline.</p>
    @endif

    @if ($record)
        <div class="mt-4 flex gap-2 overflow-x-auto text-sm">
            <button type="button" wire:click="setTab('activity')" class="rounded-full px-3 py-1 {{ $tab === 'activity' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600' }}">Activity</button>
            @foreach ($pipeline as $slug => $step)
                @php
                    $convertedActive = $slug === 'converted' && $record->converted_at;
                    $tabClass = $convertedActive
                        ? 'bg-teal-700 text-white ring-2 ring-teal-200'
                        : ($tab === $slug ? 'bg-slate-900 text-white' : ($currentStageTab === $slug ? 'bg-teal-100 text-teal-900' : 'bg-white text-slate-600'));
                @endphp
                <button type="button" wire:click="setTab('{{ $slug }}')" class="rounded-full px-3 py-1 {{ $tabClass }}">{{ $step['label'] }}</button>
            @endforeach
        </div>
    @endif

    @if (! $record)
        <form id="lead-form" wire:submit="save" class="mt-6 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
            @include('livewire.leads._lead-actions')
            @include('livewire.leads._lead-fields')
            @include('livewire.leads._lead-actions')
        </form>
    @else
        @if ($tab === 'activity')
            <div class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">All activity</h2>
                <p class="mt-1 text-sm text-slate-500">Every logged call, note, task, and follow-up for this lead.</p>
            </div>
        @elseif ($tab === 'converted')
            <div class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">{{ $pipeline['converted']['label'] }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $pipeline['converted']['description'] }}</p>
                @if ($record->converted_at)
                    <dl class="mt-4 grid gap-4 sm:grid-cols-3 text-sm">
                        <div class="rounded-xl border border-slate-200 p-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Account</dt>
                            <dd class="mt-1 font-medium">
                                @if ($record->account)
                                    @can('view', $record->account)
                                        <a class="text-teal-800" href="{{ route('accounts.edit', $record->account) }}">{{ $record->account->name }}</a>
                                    @else
                                        {{ $record->account->name }}
                                    @endcan
                                @else
                                    <span class="text-slate-500">Not linked</span>
                                @endif
                            </dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Contact</dt>
                            <dd class="mt-1 font-medium">
                                @if ($record->contact)
                                    {{ $record->contact->full_name }}
                                @else
                                    <span class="text-slate-500">Not linked</span>
                                @endif
                            </dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Opportunity</dt>
                            <dd class="mt-1 font-medium">
                                @if ($record->opportunity)
                                    @can('view', $record->opportunity)
                                        <a class="text-teal-800" href="{{ route('opportunities.edit', $record->opportunity) }}">{{ $record->opportunity->name }}</a>
                                    @else
                                        {{ $record->opportunity->name }}
                                    @endcan
                                @else
                                    <span class="text-slate-500">Not linked</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-4 text-sm text-slate-600">This lead is not converted yet. Qualify the lead, then convert it into an account, contact, and opportunity.</p>
                    @if ($record->stage?->slug === 'qualified')
                        @can('opportunities.create')
                            <a href="{{ route('leads.convert', $record) }}" class="mt-3 inline-flex rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Convert</a>
                        @endcan
                    @endif
                @endif
            </div>
        @else
            <div class="mt-6 rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="text-lg font-semibold">{{ $pipeline[$tab]['label'] ?? 'Lead' }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $pipeline[$tab]['description'] ?? '' }}</p>
            </div>
        @endif
        <div class="lead-form-split mt-4">
            <div class="lead-form-pane">
                <form id="lead-form" wire:submit="save" class="grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
                    @include('livewire.leads._lead-actions')
                    @include('livewire.leads._lead-fields')
                    @include('livewire.leads._lead-actions')
                </form>
            </div>
            <div class="lead-activity-pane">
                @include('livewire.leads._log-activity')
            </div>
        </div>
        <div class="mt-4">
            @include('livewire.leads._activity-list', [
                'listedActivities' => $tab === 'activity' ? $record->activities : $record->activities->take(5),
                'activityHeading' => $tab === 'activity' ? 'All activity' : 'Latest activity',
                'showSeeAll' => $tab !== 'activity',
            ])
        </div>
        <div class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="font-semibold">Documents</h2>
            @can('create', App\Models\Document::class)
                <form wire:submit="saveDocument" class="mt-3 flex flex-wrap items-center gap-3">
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
    @endif
</div>
