<div>
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Roles and permissions</h1>
        @if ($editable)<button wire:click="save" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save permissions</button>@endif
    </div>
    @if ($statusMessage)
        <div class="mt-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-900">{{ $statusMessage }}</div>
    @endif
    <div class="mt-4 space-y-6">
        @foreach ($roles as $role)
            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">{{ $role->name }}</h2>
                <div class="mt-3 grid gap-4 md:grid-cols-2">
                    @foreach ($modules as $module => $actions)
                        <div>
                            <p class="text-sm font-medium">{{ $module }}</p>
                            <div class="mt-1 flex flex-wrap gap-3 text-xs">
                                @foreach ($actions as $action)
                                    <label class="flex items-center gap-1">
                                        <input type="checkbox" @disabled(! $editable || $role->name === 'Super Admin') wire:model="matrix.{{ $role->id }}.{{ $module }}.{{ $action }}">
                                        {{ $action }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
