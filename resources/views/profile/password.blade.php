<x-layouts.app>
    <h1 class="text-2xl font-semibold">Change password</h1>
    <form method="POST" action="{{ route('user-password.update') }}" class="mt-6 max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @if (session('status'))
            <div class="rounded-lg bg-teal-50 px-3 py-2 text-sm text-teal-800">Password updated.</div>
        @endif
        <x-field label="Current password" name="current_password">
            <input name="current_password" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <x-field label="New password" name="password">
            <input name="password" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <x-field label="Confirm password" name="password_confirmation">
            <input name="password_confirmation" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save password</button>
    </form>
</x-layouts.app>
