<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Opportunities</h1>
        <div class="flex gap-2">
            <button wire:click="$set('mode', 'list')" class="rounded-lg px-3 py-2 text-sm {{ $mode === 'list' ? 'bg-slate-900 text-white' : 'bg-white' }}">List</button>
            <button wire:click="$set('mode', 'board')" class="rounded-lg px-3 py-2 text-sm {{ $mode === 'board' ? 'bg-slate-900 text-white' : 'bg-white' }}">Kanban</button>
            @can('opportunities.create')<a href="{{ route('opportunities.create') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">New opportunity</a>@endcan
        </div>
    </div>
    <input wire:model.live.debounce.300ms="search" placeholder="Search opportunities" class="mt-4 w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm">

    @if ($pendingId)
        <form wire:submit="confirmLost" class="mt-4 flex flex-wrap items-center gap-2 rounded-xl bg-amber-50 p-4">
            <input wire:model="lostReason" placeholder="Reason this deal was lost" class="min-w-64 flex-1 rounded-lg border border-amber-200 px-3 py-2 text-sm">
            @error('opportunity.lost_reason') <span class="text-sm text-red-700">{{ $message }}</span> @enderror
            <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Move to Lost</button>
        </form>
    @endif

    @if ($mode === 'list')
        <div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="px-3 py-3">#</th><th class="px-3 py-3">Opportunity</th><th>Account</th><th>Assigned to</th><th>Stage</th><th>Value</th><th>Probability</th><th>Close</th><th></th></tr></thead>
                <tbody>
                    @forelse ($opportunities as $opportunity)
                        <tr class="border-t border-slate-100">
                            <td class="px-3 py-3 tabular-nums text-slate-500">{{ $opportunities->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-3"><a class="font-medium text-teal-800" href="{{ route('opportunities.show', $opportunity) }}">{{ $opportunity->name }}</a><div class="text-xs text-slate-500">{{ $opportunity->reference }}</div></td>
                            <td>{{ $opportunity->account?->name }}</td>
                            <td>{{ $opportunity->owner?->name }}</td>
                            <td>{{ $opportunity->stage?->name }}</td>
                            <td>{{ number_format((float) $opportunity->deal_value, 0) }}</td>
                            <td>{{ $opportunity->probability }}%</td>
                            <td>{{ optional($opportunity->expected_close_date)->toFormattedDateString() }}</td>
                            <td class="px-3 py-3"><x-delete-entry :id="$opportunity->id" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-3 py-8 text-center text-slate-500">No opportunities yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $opportunities->links() }}</div>
    @else
        <div class="mt-4 flex gap-3 overflow-x-auto pb-4">
            @foreach ($stages as $stage)
                <div class="w-72 shrink-0 rounded-2xl bg-slate-200/70 p-3" @dragover.prevent @drop.prevent="$wire.moveCard(parseInt($event.dataTransfer.getData('text/plain')), {{ $stage->id }})">
                    <h2 class="px-1 text-sm font-semibold">{{ $stage->name }}</h2>
                    <div class="mt-2 space-y-2">
                        @foreach ($board->get($stage->id, collect()) as $card)
                            <article draggable="true" @dragstart="$event.dataTransfer.setData('text/plain', '{{ $card->id }}')" class="cursor-grab rounded-xl bg-white p-3 text-sm shadow-sm">
                                <a href="{{ route('opportunities.show', $card) }}" class="font-medium text-teal-800">{{ $card->name }}</a>
                                <p class="text-slate-500">{{ $card->account?->name }}</p>
                                <p class="mt-1">{{ number_format((float) $card->deal_value, 0) }} · {{ $card->probability }}%</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
