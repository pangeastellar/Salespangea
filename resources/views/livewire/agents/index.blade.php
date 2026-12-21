<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Agent/Owner</h1>
            <p class="text-sm text-slate-500">Channel partners for the business units you can see.</p>
        </div>
        @can('create', \App\Models\Agent::class)
            <a href="{{ route('agents.create') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">New agent/owner</a>
        @endcan
    </div>
    <div class="mt-4 grid gap-3 rounded-2xl bg-white p-4 shadow-sm md:grid-cols-4">
        <input wire:model.live.debounce.300ms="search" placeholder="Search name, email, phone" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select wire:model.live="state" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">All states</option>
            @foreach ($states as $item)
                <option value="{{ $item }}">{{ $item }}</option>
            @endforeach
        </select>
        <select wire:model.live="city" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" @disabled($state === '')>
            <option value="">All cities</option>
            @foreach ($cities as $item)
                <option value="{{ $item }}">{{ $item }}</option>
            @endforeach
        </select>
        <input wire:model.live.debounce.300ms="workLocation" placeholder="Work location" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select wire:model.live="ownerId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">All owners</option>
            @foreach ($owners as $owner)
                <option value="{{ $owner->id }}">{{ $owner->name }}</option>
            @endforeach
        </select>
        @if ($units->isNotEmpty())
            <select wire:model.live="unitId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All units</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                @endforeach
            </select>
        @endif
    </div>
    <div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-3 py-3">#</th>
                    <th class="px-3 py-3">Name</th>
                    <th>Type</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>City</th>
                    <th>State</th>
                    <th>Work location</th>
                    <th>Unit</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($agents as $agent)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-3 tabular-nums text-slate-500">{{ $agents->firstItem() + $loop->index }}</td>
                        <td class="px-3 py-3">
                            <a class="font-medium text-teal-800" href="{{ route('agents.edit', $agent) }}">{{ $agent->full_name }}</a>
                            <div class="text-xs text-slate-500">{{ $agent->reference }}</div>
                        </td>
                        <td>{{ $agent->type_label }}</td>
                        <td>{{ $agent->phone }}</td>
                        <td>{{ $agent->email }}</td>
                        <td>{{ $agent->city }}</td>
                        <td>{{ $agent->state }}</td>
                        <td>{{ $agent->work_location }}</td>
                        <td>{{ $agent->businessUnit?->code }}</td>
                        <td class="px-3 py-3"><x-delete-entry :id="$agent->id" /></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-3 py-8 text-center text-slate-500">No agents or owners yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $agents->links() }}</div>
</div>
