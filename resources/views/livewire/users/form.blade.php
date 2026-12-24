<div>
    <h1 class="text-2xl font-semibold">{{ $userId ? 'Edit user' : 'New user' }}</h1>
    @if ($statusMessage)
        <div class="mt-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-900">{{ $statusMessage }}</div>
    @endif
    <form wire:submit="save" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
        <x-field label="First name" name="user.first_name"><input wire:model="user.first_name" value="{{ $user['first_name'] ?? '' }}" autocomplete="given-name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Last name" name="user.last_name"><input wire:model="user.last_name" value="{{ $user['last_name'] ?? '' }}" autocomplete="family-name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Email" name="user.email"><input wire:model="user.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Phone" name="user.phone"><input wire:model="user.phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        @unless ($userId)
            <p class="text-sm text-slate-600 md:col-span-2">A temporary password will be emailed to this user, with a link to change it. Users change their own password from their profile.</p>
        @endunless
        <x-field label="Role" name="user.role"><select wire:model.live="user.role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($roles as $role)<option value="{{ $role->name }}">{{ $role->name }}</option>@endforeach</select></x-field>
        <x-field label="Business unit" name="user.business_unit_id"><select wire:model="user.business_unit_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">None (cross-unit role)</option>@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></x-field>
        <x-field label="Manager" name="user.manager_id"><select wire:model="user.manager_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">None</option>@foreach ($managers as $manager)<option value="{{ $manager->id }}">{{ $manager->name }}</option>@endforeach</select></x-field>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="user.is_active"> Active</label>
        <div class="md:col-span-2">
            <h2 class="font-semibold">Extra permissions</h2>
            <p class="text-xs text-slate-500">Selected items are granted directly, on top of the role. They appear in the menu the next time this user signs in. Items marked “role” already come from the selected role; select them anyway when you need a direct grant (for example Agent/Owner for PFL executives).</p>
            <div class="mt-3 grid gap-4 md:grid-cols-2">
                @foreach ($modules as $module => $actions)
                    <div>
                        <p class="text-sm font-medium capitalize">{{ $module }}</p>
                        <div class="mt-1 flex flex-wrap gap-2">
                            @foreach ($actions as $action)
                                @php $permission = $module.'.'.$action; @endphp
                                <button
                                    type="button"
                                    wire:click="toggleExtraPermission('{{ $permission }}')"
                                    class="rounded-full border px-2 py-1 text-xs {{ in_array($permission, $extraPermissions, true) ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700' }}"
                                >
                                    {{ $action }}
                                    @if (in_array($permission, $rolePermissions, true))
                                        <span class="{{ in_array($permission, $extraPermissions, true) ? 'text-teal-100' : 'text-slate-400' }}">(role)</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="flex flex-wrap gap-2 md:col-span-2">
            <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save user</button>
            @if ($userId)
                @can('users.edit')
                    <button type="button" wire:click="sendPasswordReset" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:border-teal-600 hover:text-teal-700">Reset password</button>
                @endcan
                <x-delete-entry class="px-4 py-2" />
            @endif
        </div>
    </form>
</div>
