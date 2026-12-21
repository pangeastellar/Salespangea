<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'SalesPangea' }}</title>
    <script>
        try {
            if (localStorage.getItem('salespangea-sidebar') === 'collapsed') {
                document.documentElement.dataset.sidebar = 'collapsed';
            }
        } catch (e) {}
    </script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .app-sidebar { position: fixed; inset: 0 auto 0 0; z-index: 40; display: none; width: 15rem; flex-direction: column; overflow: hidden; }
        .app-sidebar.is-open { display: flex; }
        .app-nav { min-height: 0; flex: 1 1 auto; overflow-y: auto; }
        .app-header { position: sticky; top: 0; z-index: 20; background: #fff; }
        @media (min-width: 1024px) {
            .app-shell { height: 100vh; overflow: hidden; }
            .app-sidebar { position: static; z-index: auto; display: flex; width: auto; height: 100vh; }
            .app-main { height: 100vh; overflow-y: auto; }
        }
        .lead-form-split { display: flex; flex-wrap: nowrap; align-items: flex-start; gap: 1rem; }
        .lead-form-pane { flex: 7 1 0; min-width: 0; }
        .lead-activity-pane { flex: 3 1 0; min-width: 0; position: sticky; top: 4.5rem; }
    </style>
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div
        class="app-shell"
        x-data="{
            open: false,
            collapsed: document.documentElement.dataset.sidebar === 'collapsed',
            toggle() {
                this.collapsed = !this.collapsed;
                const state = this.collapsed ? 'collapsed' : 'open';
                document.documentElement.dataset.sidebar = state;
                localStorage.setItem('salespangea-sidebar', state);
            }
        }"
    >
        <aside class="app-sidebar bg-slate-950 text-slate-200" :class="open ? 'is-open' : ''">
            <div class="sidebar-header flex shrink-0 items-center justify-between gap-2 px-4 py-5">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2 text-white">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-teal-600 text-xs font-semibold">SP</span>
                    <span class="brand-name truncate text-lg font-semibold tracking-wide">SalesPangea</span>
                </a>
                <button type="button" class="hidden rounded-lg p-1.5 text-slate-300 hover:bg-slate-800 hover:text-white lg:inline-flex" @click="toggle()" :aria-label="collapsed ? 'Expand menu' : 'Collapse menu'" :title="collapsed ? 'Expand menu' : 'Collapse menu'">
                    <svg x-show="!collapsed" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg>
                    <svg x-show="collapsed" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m10 6 6 6-6 6"/></svg>
                </button>
            </div>
            <nav class="app-nav space-y-1 px-3 pb-6 text-sm">
                @php
                    $links = [
                        ['dashboard', 'Dashboard', 'pipeline.view', 'dashboard'],
                        ['leads.index', 'Leads', 'leads.view', 'leads'],
                        ['accounts.index', 'Accounts', 'accounts.view', 'accounts'],
                        ['agents.index', 'Agent/Owner', 'agents.view', 'agents'],
                        ['properties.index', 'Properties', 'properties.view', 'properties'],
                        ['opportunities.index', 'Opportunities', 'opportunities.view', 'opportunities'],
                        ['pipeline', 'Pipeline', 'pipeline.view', 'pipeline'],
                        ['users.index', 'Users', 'users.view', 'users'],
                        ['roles.index', 'Roles', 'roles.view', 'roles'],
                        ['settings.index', 'Settings', 'settings.manage', 'settings'],
                        ['settings.meta', 'Meta', 'meta.manage', 'meta'],
                    ];
                @endphp
                @foreach ($links as [$route, $label, $permission, $icon])
                    @php
                        $navAllowed = match ($permission) {
                            'agents.view' => auth()->user()->can('viewAny', \App\Models\Agent::class),
                            'properties.view' => auth()->user()->can('viewAny', \App\Models\Property::class),
                            default => auth()->user()->can($permission),
                        };
                    @endphp
                    @if ($navAllowed)
                        <a href="{{ route($route) }}" title="{{ $label }}" class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 {{ request()->routeIs($route) || request()->routeIs(str_replace('.index', '.*', $route)) ? 'bg-teal-700 text-white' : 'text-slate-200 hover:bg-slate-800' }}">
                            <x-nav-icon :name="$icon" />
                            <span class="nav-label truncate">{{ $label }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        </aside>
        <div class="app-main min-w-0">
            <header class="app-header flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 lg:px-8">
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1 text-sm lg:hidden" @click="open = !open">Menu</button>
                <div class="text-sm text-slate-500">
                    {{ auth()->user()->name }}
                    @if (auth()->user()->businessUnit)
                        <span class="ml-2 rounded-full bg-teal-50 px-2 py-0.5 text-xs font-semibold text-teal-800">{{ auth()->user()->businessUnit->code }}</span>
                    @else
                        <span class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">All units</span>
                    @endif
                </div>
                <div class="flex items-center gap-4">
                    <livewire:notifications.bell />
                    <a href="{{ route('profile.password') }}" class="text-sm text-slate-600 hover:text-slate-900">Password</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="text-sm font-medium text-slate-700">Log out</button>
                    </form>
                </div>
            </header>
            <main class="px-4 py-6 lg:px-8">
                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-900">{{ session('status') }}</div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
