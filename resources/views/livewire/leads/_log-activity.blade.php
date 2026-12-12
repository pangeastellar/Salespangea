@can('activities.create')
    <form wire:submit="saveActivity" class="space-y-3 rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Log activity</h2>
        <select wire:model="activity.activity_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select>
        <input wire:model="activity.subject" placeholder="Subject" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error('activity.subject') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
        <textarea wire:model="activity.description" rows="3" placeholder="Notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
        <input wire:model="activity.activity_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <div class="grid grid-cols-2 gap-2">
            <input wire:model="activity.start_time" type="time" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input wire:model="activity.end_time" type="time" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <select wire:model="activity.assigned_to" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select>
        <input wire:model="activity.outcome" placeholder="Outcome" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input wire:model="activity.next_follow_up_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="activity.completed"> Mark complete</label>
        <button class="w-full rounded-lg bg-teal-700 px-3 py-2 text-sm font-semibold text-white">Save activity</button>
    </form>
@endcan
