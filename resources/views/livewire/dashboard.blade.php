<div>
    <h1 class="text-2xl font-semibold">Dashboard</h1>
    <p class="mt-1 text-sm text-slate-500">Work that is open, due, and in the pipeline.</p>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Open leads</p><p class="mt-2 text-3xl font-semibold">{{ $openLeads }}</p></div>
        <div class="rounded-2xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Overdue follow-ups</p><p class="mt-2 text-3xl font-semibold">{{ $overdue }}</p></div>
        <div class="rounded-2xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Due today</p><p class="mt-2 text-3xl font-semibold">{{ $dueToday }}</p></div>
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Weighted pipeline</p>
            <p class="mt-2 text-3xl font-semibold">{{ $pipeline ? number_format($pipeline['weighted'], 0) : '—' }}</p>
        </div>
    </div>
    @if ($pipeline)
        <div class="mt-6 rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Open pipeline by stage</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-slate-500"><tr><th class="py-2">Stage</th><th>Deals</th><th>Value</th><th>Weighted</th></tr></thead>
                    <tbody>
                        @forelse ($pipeline['stages'] as $stage)
                            <tr class="border-t border-slate-100"><td class="py-2">{{ $stage['name'] }}</td><td>{{ $stage['count'] }}</td><td>{{ number_format($stage['value'], 0) }}</td><td>{{ number_format($stage['weighted'], 0) }}</td></tr>
                        @empty
                            <tr><td class="py-3 text-slate-500" colspan="4">No open opportunities.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    <div class="mt-6 rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Upcoming follow-ups</h2>
        <ul class="mt-3 divide-y divide-slate-100 text-sm">
            @forelse ($followUps as $item)
                <li class="flex items-center justify-between py-2">
                    <span>{{ $item->subject }} <span class="text-slate-400">{{ $item->type?->name }}</span></span>
                    <span class="{{ $item->next_follow_up_date->isPast() ? 'text-red-600' : 'text-slate-500' }}">{{ $item->next_follow_up_date->toFormattedDateString() }}</span>
                </li>
            @empty
                <li class="py-2 text-slate-500">Nothing scheduled.</li>
            @endforelse
        </ul>
    </div>
</div>
