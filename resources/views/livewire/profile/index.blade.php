<div class="max-w-3xl space-y-6">
    <h1 class="text-2xl font-semibold">My profile</h1>

    @if ($profileStatus)
        <div class="rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-900">{{ $profileStatus }}</div>
    @endif

    <form wire:submit="saveProfile" class="grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
        <div class="md:col-span-2 flex flex-wrap items-center gap-4">
            <x-user-avatar :user="$user" size="lg" />
            <div>
                <p class="text-sm font-medium text-slate-700">Profile photo</p>
                <p class="mt-0.5 text-xs text-slate-500">JPG or PNG, up to 2 MB. This photo appears in the header.</p>
                <input wire:model="photo" type="file" accept="image/*" class="mt-2 block text-sm">
                @error('photo') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
        </div>
        <x-field label="First name" name="first_name">
            <input wire:model="first_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </x-field>
        <x-field label="Last name" name="last_name">
            <input wire:model="last_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </x-field>
        <x-field label="Email" name="email">
            <input value="{{ $email }}" type="email" readonly class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
            <p class="mt-1 text-xs text-slate-500">Registered email used to sign in. It cannot be changed here.</p>
        </x-field>
        <x-field label="Phone" name="phone">
            <input wire:model="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </x-field>
        <div class="md:col-span-2">
            <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save profile</button>
        </div>
    </form>

    <section class="rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Extra permissions</h2>
        <p class="mt-1 text-sm text-slate-500">These are granted in addition to your role and are available after you sign in.</p>
        @if ($extraPermissions->isEmpty())
            <p class="mt-3 text-sm text-slate-600">No extra permissions are assigned to this account.</p>
        @else
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach ($extraPermissions as $permission)
                    <li class="rounded-full bg-teal-50 px-3 py-1 text-xs font-medium text-teal-800">{{ $permission }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <form wire:submit="updatePassword" class="max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Change password</h2>
        <p class="text-sm text-slate-500">Only you can change the password for this account.</p>
        @if ($passwordStatus)
            <div class="rounded-lg border border-teal-200 bg-teal-50 px-3 py-2 text-sm text-teal-900">{{ $passwordStatus }}</div>
        @endif
        <x-field label="Current password" name="current_password">
            <input wire:model="current_password" type="password" autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <x-field label="New password" name="password">
            <input wire:model="password" type="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <x-field label="Confirm password" name="password_confirmation">
            <input wire:model="password_confirmation" type="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save password</button>
    </form>
</div>
