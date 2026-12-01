<div class="relative" x-data="{ open: false }">
    <button type="button" class="relative text-sm text-slate-600" @click="open = !open">
        Alerts
        @if ($items->isNotEmpty())
            <span class="ml-1 rounded-full bg-teal-700 px-1.5 text-xs text-white">{{ $items->count() }}</span>
        @endif
    </button>
    <div x-show="open" x-cloak class="absolute right-0 z-20 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
        @forelse ($items as $item)
            <button type="button" wire:click="markRead('{{ $item->id }}')" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-50">
                <span class="font-medium">{{ $item->data['title'] ?? 'Notice' }}</span>
                <span class="mt-1 block text-slate-500">{{ $item->data['body'] ?? '' }}</span>
            </button>
        @empty
            <p class="px-3 py-2 text-sm text-slate-500">No new alerts.</p>
        @endforelse
    </div>
</div>
