@props(['name'])

@php
    $paths = [
        'dashboard' => '<path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5Z"/>',
        'leads' => '<path d="M16 19v-1.2A3.8 3.8 0 0 0 12.2 14H7.8A3.8 3.8 0 0 0 4 17.8V19"/><circle cx="10" cy="8" r="3"/><path d="M19 8v6M16 11h6"/>',
        'accounts' => '<path d="M4 20V6.5A1.5 1.5 0 0 1 5.5 5H14v15"/><path d="M14 9h4.5A1.5 1.5 0 0 1 20 10.5V20"/><path d="M4 20h16M8 8.5h2M8 12h2M8 15.5h2"/>',
        'agents' => '<path d="M16 19v-1.1A3.4 3.4 0 0 0 12.6 14.5H8.4A3.4 3.4 0 0 0 5 17.9V19"/><circle cx="10.5" cy="8" r="2.6"/><path d="M19 8.2a2.2 2.2 0 1 0-1-.2"/><path d="M21 19v-.8A2.8 2.8 0 0 0 18.6 15.6"/>',
        'properties' => '<path d="M4 20V10l8-6 8 6v10"/><path d="M9 20v-6h6v6"/>',
        'opportunities' => '<path d="M8 7V5.5A1.5 1.5 0 0 1 9.5 4h5A1.5 1.5 0 0 1 16 5.5V7"/><path d="M4.5 7h15A1.5 1.5 0 0 1 21 8.5v9A2.5 2.5 0 0 1 18.5 20h-13A2.5 2.5 0 0 1 3 17.5v-9A1.5 1.5 0 0 1 4.5 7Z"/><path d="M3 12h18"/>',
        'pipeline' => '<path d="M5 19V10M12 19V5M19 19v-7"/>',
        'users' => '<path d="M16 19v-1.2A3.8 3.8 0 0 0 12.2 14H6.8A3.8 3.8 0 0 0 3 17.8V19"/><circle cx="9.5" cy="8" r="3"/><path d="M17 11a2.8 2.8 0 1 0-1.2-5.3"/><path d="M21 19v-1.1A3.4 3.4 0 0 0 18.2 15"/>',
        'roles' => '<path d="M12 3 5 6v5.2c0 4.2 2.9 7.2 7 8.8 4.1-1.6 7-4.6 7-8.8V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.2M12 18.3v2.2M3.5 12h2.2M18.3 12h2.2M6 6l1.6 1.6M16.4 16.4 18 18M18 6l-1.6 1.6M7.6 16.4 6 18"/>',
        'meta' => '<path d="M8 8.5 4 12l4 3.5"/><path d="M16 8.5 20 12l-4 3.5"/><path d="M13 6 11 18"/>',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    {!! $paths[$name] ?? $paths['dashboard'] !!}
</svg>
