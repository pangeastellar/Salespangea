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
    @can('leads.assign')
        <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
            <select wire:model="assignTo" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Assign selected to</option>@foreach ($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach</select>
            <button wire:click="bulkAssign" class="rounded-lg border border-slate-300 px-3 py-2">Assign</button>
            <select wire:model="bulkStageId" class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Set stage</option>@foreach ($stages->where('is_converted', false) as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select>
            <button wire:click="bulkStatus" class="rounded-lg border border-slate-300 px-3 py-2">Update stage</button>
        </div>
    @endcan
    <div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr>
                <th class="px-3 py-3"></th><th class="px-3 py-3">Lead</th><th>Company</th><th>Channel</th><th>Campaign</th><th>Stage</th><th>Owner</th><th>Unit</th><th>Created</th><th></th>
            </tr></thead>
            <tbody>
                @forelse ($leads as $lead)
                    <tr class="border-t border-slate-100">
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
                    <tr><td colspan="10" class="px-3 py-8 text-center text-slate-500">No leads match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $leads->links() }}</div>
</div>
