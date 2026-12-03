@props(['id' => null])

@if (auth()->user()?->hasRole(\App\Support\Roles::SUPER_ADMIN))
    <button
        type="button"
        wire:click="deleteEntry({{ $id ?? '' }})"
        wire:confirm="Delete this entry? This cannot be undone."
        {{ $attributes->merge(['class' => 'rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700']) }}
    >Delete</button>
@endif
