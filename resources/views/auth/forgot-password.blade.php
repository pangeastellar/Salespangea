<x-layouts.guest>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <h2 class="text-xl font-semibold">Reset password</h2>
        @if (session('status'))
            <div class="rounded-lg bg-teal-50 px-3 py-2 text-sm text-teal-800">{{ session('status') }}</div>
        @endif
        <x-field label="Email" name="email">
            <input name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <button class="w-full rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Email reset link</button>
        <a href="{{ route('login') }}" class="block text-center text-sm text-teal-700">Back to sign in</a>
    </form>
</x-layouts.guest>
