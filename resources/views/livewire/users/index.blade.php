<div>
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Users</h1>
        @can('users.create')<a href="{{ route('users.create') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">New user</a>@endcan
    </div>
    <input wire:model.live.debounce.300ms="search" placeholder="Search users" class="mt-4 w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm">
    @if ($statusMessage)
        <div class="mt-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-900">{{ $statusMessage }}</div>
    @endif
    <div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="px-3 py-3">#</th><th class="px-3 py-3">Name</th><th>Role</th><th>Unit</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-3 tabular-nums text-slate-500">{{ $users->firstItem() + $loop->index }}</td>
                        <td class="px-3 py-3">
                            @can('users.edit')
                                <a class="font-medium text-teal-800 hover:text-cyan-500" href="{{ route('users.edit', $user) }}">{{ $user->name }}</a>
                            @else
                                <span class="font-medium text-slate-800">{{ $user->name }}</span>
                            @endcan
                            <div class="text-xs text-slate-500">{{ $user->email }}</div>
                        </td>
                        <td>{{ $user->roles->pluck('name')->join(', ') }}</td>
                        <td>{{ $user->businessUnit?->code ?: 'All' }}</td>
                        <td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="flex items-center gap-3 px-3 py-3">
                            @can('users.edit')
                                <button type="button" wire:click="sendPasswordReset({{ $user->id }})" class="text-xs font-medium text-teal-800 hover:text-cyan-500 hover:underline">Reset password</button>
                                @if ($user->is_active)<button wire:click="deactivate({{ $user->id }})" class="text-xs text-red-700">Deactivate</button>@endif
                            @endcan
                            <x-delete-entry :id="$user->id" class="px-2 py-1 text-xs" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</div>
