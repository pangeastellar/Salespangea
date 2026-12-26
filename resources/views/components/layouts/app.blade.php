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
        .sp-combobox { position: relative; width: 100%; }
        .sp-combobox-trigger { display: flex; width: 100%; min-height: 40px; max-height: 40px; align-items: center; justify-content: space-between; gap: 8px; box-sizing: border-box; margin: 0; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; padding: 8px 12px; text-align: left; font-size: 14px; line-height: 20px; cursor: pointer; }
        .sp-combobox-value { display: block; min-width: 0; flex: 1 1 auto; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #94a3b8; }
        .sp-combobox-value.is-selected { color: #0f172a; }
        .sp-combobox-chevron { display: block; width: 0; height: 0; flex: 0 0 auto; border-left: 5px solid transparent; border-right: 5px solid transparent; border-top: 6px solid #94a3b8; }
        .sp-combobox-menu { position: absolute; top: calc(100% + 4px); right: 0; left: 0; z-index: 80; display: none !important; max-height: 240px; flex-direction: column; overflow: hidden; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; box-shadow: 0 10px 15px -3px rgb(15 23 42 / 0.12); }
        .sp-combobox-menu.is-open { display: flex !important; }
        .sp-combobox-search { flex: 0 0 auto; border-bottom: 1px solid #e2e8f0; padding: 8px; }
        .sp-combobox-search input { display: block; width: 100%; box-sizing: border-box; margin: 0; border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 12px; font-size: 14px; line-height: 20px; }
        .sp-combobox-options { min-height: 0; flex: 1 1 auto; margin: 0; overflow-x: hidden; overflow-y: auto; list-style: none; padding: 4px 0; max-height: 180px; }
        .sp-combobox-options li { margin: 0; padding: 0; }
        .sp-combobox-options button { display: block; width: 100%; box-sizing: border-box; margin: 0; border: 0; background: transparent; padding: 8px 12px; text-align: left; font-size: 14px; line-height: 20px; color: #0f172a; cursor: pointer; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sp-combobox-options button.is-placeholder { color: #64748b; }
        .sp-combobox-options button.is-active, .sp-combobox-options button:hover { background: #f0fdfa; }
        .sp-combobox-options button.is-current { font-weight: 600; color: #134e4a; }
        .sp-combobox-empty { padding: 8px 12px; color: #64748b; font-size: 14px; }
        .user-avatar { display: inline-flex; flex-shrink: 0; align-items: center; justify-content: center; overflow: hidden; border-radius: 9999px; background: #e2e8f0; color: #64748b; }
        .user-avatar--md { width: 32px; height: 32px; }
        .user-avatar--lg { width: 40px; height: 40px; }
        .user-avatar img { display: block; width: 100%; height: 100%; max-width: 100%; max-height: 100%; object-fit: cover; }
        .user-avatar svg { width: 18px; height: 18px; }
        .user-avatar--lg svg { width: 22px; height: 22px; }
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
                        ['dashboard', 'Dashboard', 'dashboard', 'dashboard'],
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
                            'dashboard' => auth()->user()->can('pipeline.view') || auth()->user()->can('leads.view') || auth()->user()->can('accounts.view'),
                            'agents.view' => auth()->user()->can('viewAny', \App\Models\Agent::class),
                            'properties.view' => auth()->user()->can('viewAny', \App\Models\Property::class),
                            'settings.manage' => auth()->user()->can('settings.manage') || auth()->user()->can('settings.mail'),
                            'meta.manage' => auth()->user()->canAccessMeta(),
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
                    <a href="{{ route('profile.index') }}" class="rounded-full ring-offset-2 hover:ring-2 hover:ring-teal-600" title="My profile" aria-label="My profile">
                        <x-user-avatar :user="auth()->user()" />
                    </a>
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
