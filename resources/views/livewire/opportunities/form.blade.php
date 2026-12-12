<div>
    <h1 class="text-2xl font-semibold">{{ $opportunityId ? 'Edit opportunity' : 'New opportunity' }}</h1>
    @if (! $record)
        <form wire:submit="save" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2" @if (! $canEdit) onsubmit="return false" @endif>
            @include('livewire.opportunities._opportunity-fields')
        </form>
    @else
        <div class="mt-4 grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 space-y-4">
                <form wire:submit="save" class="grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2" @if (! $canEdit) onsubmit="return false" @endif>
                    @include('livewire.opportunities._opportunity-fields')
                </form>
                <div class="rounded-2xl bg-white p-5 shadow-sm">
                    @if ($record->lead)
                        <p class="text-sm">Original lead: <a class="text-teal-800" href="{{ route('leads.edit', $record->lead) }}">{{ $record->lead->reference }}</a></p>
                    @endif
                    <form wire:submit="saveDocument" class="mt-4 flex items-center gap-2">
                        <input type="file" wire:model="upload">
                        <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Upload proposal</button>
                    </form>
                    <ul class="mt-2 text-sm">@foreach ($record->documents as $document)<li><a class="text-teal-800" href="{{ route('documents.download', $document) }}">{{ $document->original_name }}</a></li>@endforeach</ul>
                    <h3 class="mt-4 font-semibold">Stage history</h3>
                    <ul class="mt-2 text-sm">@foreach ($record->statusHistories as $row)<li>{{ $row->from_status ?: 'Created' }} → {{ $row->to_status }}</li>@endforeach</ul>
                </div>
            </div>
            <aside class="space-y-4 lg:sticky lg:top-4">
                <div class="rounded-2xl bg-white p-5 shadow-sm">
                    <h2 class="font-semibold">Timeline</h2>
                    <ul class="mt-3 max-h-[28rem] space-y-3 overflow-y-auto text-sm">
                        @forelse ($record->activities as $item)
                            <li class="border-b border-slate-100 pb-2">
                                <span class="font-medium">{{ $item->subject }}</span>
                                <span class="text-slate-400">{{ $item->type?->name }} · {{ $item->activity_date->toFormattedDateString() }}</span>
                                <p>{{ $item->description }}</p>
                                @if (! $item->completed_at)<button type="button" wire:click="complete({{ $item->id }})" class="text-xs font-semibold text-teal-700">Mark complete</button>@endif
                            </li>
                        @empty
                            <li class="text-slate-500">No activity yet. Lead history stays on the original lead.</li>
                        @endforelse
                    </ul>
                    @can('activities.create')
                        <form wire:submit="saveActivity" class="mt-4 grid gap-2">
                            <select wire:model="activity.activity_type_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select>
                            <input wire:model="activity.subject" placeholder="Subject" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <textarea wire:model="activity.description" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" rows="2"></textarea>
                            <input wire:model="activity.next_follow_up_date" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button class="rounded-lg bg-teal-700 px-3 py-2 text-sm text-white">Add activity</button>
                        </form>
                    @endcan
                </div>
            </aside>
        </div>
    @endif
</div>
