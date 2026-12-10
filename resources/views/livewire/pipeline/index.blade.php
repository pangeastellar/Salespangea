<div>
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Pipeline</h1>
        @if ($units->isNotEmpty())
            <select wire:model.live="unitId" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All units</option>@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select>
        @endif
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Open deals</p><p class="text-3xl font-semibold">{{ $summary['count'] }}</p></div>
        <div class="rounded-2xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Pipeline value</p><p class="text-3xl font-semibold">{{ number_format($summary['value'], 0) }}</p></div>
        <div class="rounded-2xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Weighted value</p><p class="text-3xl font-semibold">{{ number_format($summary['weighted'], 0) }}</p></div>
    </div>
    <div class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="text-left text-slate-500"><tr><th class="py-2">#</th><th class="py-2">Stage</th><th>Deals</th><th>Value</th><th>Weighted</th></tr></thead>
            <tbody>
                @forelse ($summary['stages'] as $stage)
                    <tr class="border-t border-slate-100"><td class="py-2 tabular-nums text-slate-500">{{ $loop->iteration }}</td><td class="py-2">{{ $stage['name'] }}</td><td>{{ $stage['count'] }}</td><td>{{ number_format($stage['value'], 0) }}</td><td>{{ number_format($stage['weighted'], 0) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-slate-500">No open pipeline.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
