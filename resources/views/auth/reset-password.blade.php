<x-layouts.guest>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <h2 class="text-xl font-semibold">Choose a new password</h2>
        <x-field label="Email" name="email">
            <input name="email" type="email" value="{{ old('email', $request->email) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <x-field label="Password" name="password">
            <input name="password" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <x-field label="Confirm password" name="password_confirmation">
            <input name="password_confirmation" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <button class="w-full rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Update password</button>
    </form>
</x-layouts.guest>
