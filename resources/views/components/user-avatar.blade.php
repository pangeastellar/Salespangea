@props(['user', 'size' => 'md'])
@php
    $box = $size === 'lg' ? 'h-24 w-24' : 'h-9 w-9';
    $icon = $size === 'lg' ? 'h-12 w-12' : 'h-5 w-5';
    $url = $user?->avatarUrl();
@endphp
<span {{ $attributes->merge(['class' => $box.' inline-grid shrink-0 place-items-center overflow-hidden rounded-full bg-slate-200 text-slate-500']) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
    @else
        <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="8" r="3.25"/>
            <path d="M5.5 19.2c.9-3.1 3.4-5.2 6.5-5.2s5.6 2.1 6.5 5.2"/>
        </svg>
    @endif
</span>
