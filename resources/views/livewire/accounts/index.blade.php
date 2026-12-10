<div>
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Accounts</h1>
        @can('accounts.create')<a href="{{ route('accounts.create') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">New account</a>@endcan
    </div>
    <input wire:model.live.debounce.300ms="search" placeholder="Search accounts" class="mt-4 w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="px-3 py-3">#</th><th class="px-3 py-3">Account</th><th>Type</th><th>Owner</th><th>Unit</th><th></th></tr></thead>
            <tbody>
                @forelse ($accounts as $account)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-3 tabular-nums text-slate-500">{{ $accounts->firstItem() + $loop->index }}</td>
                        <td class="px-3 py-3"><a class="font-medium text-teal-800" href="{{ route('accounts.show', $account) }}">{{ $account->name }}</a><div class="text-xs text-slate-500">{{ $account->reference }}</div></td>
                        <td>{{ $account->type?->name }}</td><td>{{ $account->owner?->name }}</td><td>{{ $account->businessUnit?->code }}</td>
                        <td class="px-3 py-3"><x-delete-entry :id="$account->id" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No accounts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $accounts->links() }}</div>
</div>
