<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Leads</h1>
            <p class="text-sm text-slate-500">Search, filter, and assign the leads you are allowed to see.</p>
        </div>
        @can('leads.create')
            <div class="flex gap-2">
                <a href="{{ route('leads.import') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Import CSV</a>
                <a href="{{ route('leads.create') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">New lead</a>
            </div>
        @endcan
    </div>
    <div class="mt-4 grid gap-3 rounded-2xl bg-white p-4 shadow-sm md:grid-cols-4">
        <input wire:model.live.debounce.300ms="search" placeholder="Search name, company, email, mobile" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select wire:model.live="stageId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All stages</option>@foreach ($stages as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select>
        <select wire:model.live="sourceId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All sources</option>@foreach ($sources as $source)<option value="{{ $source->id }}">{{ $source->name }}</option>@endforeach</select>
        <select wire:model.live="ownerId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All owners</option>@foreach ($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach</select>
        <select wire:model.live="priority" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All priorities</option>@foreach (['low','medium','high','urgent'] as $item)<option value="{{ $item }}">{{ ucfirst($item) }}</option>@endforeach</select>
        @if ($units->isNotEmpty())
            <select wire:model.live="unitId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All units</option>@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select>
        @endif
        <select wire:model.live="channel" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Facebook and Instagram</option><option value="facebook">Facebook</option><option value="instagram">Instagram</option></select>
        <select wire:model.live="campaignBrand" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All campaign names</option><option value="pangea">Pangea campaigns</option><option value="pfl">PFL campaigns</option></select>
        <select wire:model.live="campaignId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All campaigns</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}</option>@endforeach</select>
        <input wire:model.live="createdFrom" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input wire:model.live="createdTo" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="includeArchived"> Include archived</label>
    </div>
    @if ($bulkMessage !== '')
        <p class="mt-3 text-sm text-teal-800">{{ $bulkMessage }}</p>
    @endif
    @canany(['leads.assign', 'leads.edit'])
        <div class="mt-3 space-y-2 text-sm">
            <p class="text-slate-500">Fill every field you want to change. One click updates all of them on the selected leads. Leave a box blank to keep the current value.</p>
            <div class="flex flex-wrap items-center gap-2">
                @can('leads.assign')
                    <select wire:model.live="assignTo" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Owner</option>@foreach ($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach</select>
                @endcan
                @can('leads.edit')
                    <select wire:model.live="bulkChannel" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Channel</option><option value="facebook">Facebook</option><option value="instagram">Instagram</option></select>
                    @if ($units->isNotEmpty())
                        <select wire:model.live="bulkUnitId" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Business unit</option>@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select>
                    @endif
                    <select wire:model.live="bulkCampaignId" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Campaign</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}</option>@endforeach</select>
                    <select wire:model.live="bulkPriority" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Priority</option>@foreach (['low','medium','high','urgent'] as $item)<option value="{{ $item }}">{{ ucfirst($item) }}</option>@endforeach</select>
                    <select wire:model.live="bulkStageId" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Stage</option>@foreach ($stages->where('is_converted', false) as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select>
                @endcan
                <button type="button" wire:click="bulkUpdate" class="rounded-lg bg-teal-700 px-3 py-2 font-semibold text-white">Update selected</button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="selectAll" class="rounded-lg border border-slate-300 px-3 py-2">Select all</button>
                <button type="button" wire:click="clearSelection" class="rounded-lg border border-slate-300 px-3 py-2">Clear</button>
                @if (count($selected) > 0)
                    <span class="text-slate-500">{{ count($selected) }} selected</span>
                @endif
            </div>
        </div>
    @endcanany
    <div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-3 py-3">#</th>
                <th class="px-3 py-3">
                    <input type="checkbox" wire:click.prevent="togglePageSelection" @checked($pageSelected) aria-label="Select all on this page">
                </th><th class="px-3 py-3">Lead</th><th>Company</th><th>Channel</th><th>Campaign</th><th>Stage</th><th>Owner</th><th>Unit</th><th>Created</th><th></th>
            </tr></thead>
            <tbody>
                @forelse ($leads as $lead)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-3 tabular-nums text-slate-500">{{ $leads->firstItem() + $loop->index }}</td>
                        <td class="px-3 py-3"><input type="checkbox" value="{{ $lead->id }}" wire:model="selected"></td>
                        <td class="px-3 py-3">
                            <a href="{{ route('leads.show', $lead) }}" class="font-medium text-teal-800">{{ $lead->full_name }}</a>
                            <div class="text-xs text-slate-500">{{ $lead->reference }} · {{ $lead->email ?: $lead->mobile }}</div>
                            @if ($lead->duplicateOf)
                                <div class="text-xs font-medium text-amber-700">Duplicate of {{ $lead->duplicateOf->reference }}</div>
                            @endif
                        </td>
                        <td>{{ $lead->company_name }}</td>
                        <td>{{ $lead->external_platform === 'facebook' ? 'Facebook' : ($lead->external_platform === 'instagram' ? 'Instagram' : '') }}</td>
                        <td>{{ $lead->campaign_name }}</td>
                        <td>{{ $lead->stage?->name }}</td>
                        <td>{{ $lead->owner?->name }}</td>
                        <td>{{ $lead->businessUnit?->code }}</td>
                        <td>{{ $lead->created_at->toFormattedDateString() }}</td>
                        <td class="px-3 py-3"><x-delete-entry :id="$lead->id" /></td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="px-3 py-8 text-center text-slate-500">No leads match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $leads->links() }}</div>
</div>
