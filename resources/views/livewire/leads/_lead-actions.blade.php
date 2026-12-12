<div class="flex flex-wrap gap-2 md:col-span-2">
    @if ($canEdit)
        <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save lead</button>
    @endif
    @if ($leadId)
        <x-delete-entry class="px-4 py-2" />
    @endif
</div>
