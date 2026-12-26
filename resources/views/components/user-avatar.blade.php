@props(['user', 'size' => 'md'])
@php
    $pixels = $size === 'lg' ? 40 : 32;
    $url = $user?->avatarUrl();
@endphp
<span {{ $attributes->merge(['class' => 'user-avatar user-avatar--'.$size]) }} style="width: {{ $pixels }}px; height: {{ $pixels }}px;">
    @if ($url)
        <img src="{{ $url }}" alt="{{ $user->name }}" width="{{ $pixels }}" height="{{ $pixels }}">
    @else
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="8" r="3.25"/>
            <path d="M5.5 19.2c.9-3.1 3.4-5.2 6.5-5.2s5.6 2.1 6.5 5.2"/>
        </svg>
    @endif
</span>
