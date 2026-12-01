<x-layouts.guest>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <h2 class="text-xl font-semibold">Sign in</h2>
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif
        <x-field label="Email" name="email">
            <input name="email" type="email" value="{{ old('email') }}" required autofocus class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <x-field label="Password" name="password">
            <input name="password" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </x-field>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> Remember me
        </label>
        <button class="w-full rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white hover:bg-teal-800">Sign in</button>
        <a href="{{ route('password.request') }}" class="block text-center text-sm text-teal-700">Forgot password?</a>
    </form>
</x-layouts.guest>
