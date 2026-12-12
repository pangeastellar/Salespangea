<div>
    <h1 class="text-2xl font-semibold">{{ $opportunityId ? 'Edit opportunity' : 'New opportunity' }}</h1>
    <form wire:submit="save" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2" @if (! $canEdit) onsubmit="return false" @endif>
        <x-field label="Name" name="opportunity.name"><input wire:model="opportunity.name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Account" name="opportunity.account_id"><select wire:model.live="opportunity.account_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select></x-field>
        <x-field label="Contact" name="opportunity.contact_id"><select wire:model="opportunity.contact_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($contacts as $contact)<option value="{{ $contact->id }}">{{ $contact->full_name }}</option>@endforeach</select></x-field>
        <x-field label="Assigned to" name="opportunity.owner_id"><select wire:model="opportunity.owner_id" @disabled($lockedOwner) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></x-field>
        <x-field label="Sales manager" name="opportunity.sales_manager_id"><select wire:model="opportunity.sales_manager_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></x-field>
        <x-field label="Type" name="opportunity.type"><input wire:model="opportunity.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Product / brand" name="opportunity.product"><input wire:model="opportunity.product" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Deal value" name="opportunity.deal_value"><input wire:model="opportunity.deal_value" type="number" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Expected investment" name="opportunity.expected_investment"><input wire:model="opportunity.expected_investment" type="number" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Probability %" name="opportunity.probability"><input wire:model="opportunity.probability" type="number" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Expected close" name="opportunity.expected_close_date"><input wire:model="opportunity.expected_close_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Stage" name="opportunity.opportunity_stage_id"><select wire:model="opportunity.opportunity_stage_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($stages as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select></x-field>
        <x-field label="Source" name="opportunity.source"><input wire:model="opportunity.source" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Lost reason" name="opportunity.lost_reason"><input wire:model="opportunity.lost_reason" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <div class="md:col-span-2"><x-field label="Description" name="opportunity.description"><textarea wire:model="opportunity.description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
        @foreach ($definitions as $definition)
            <x-field :label="$definition->name" :name="'custom.'.$definition->id"><input wire:model="custom.{{ $definition->id }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        @endforeach
        <div class="flex flex-wrap gap-2 md:col-span-2">
            @if ($canEdit)
                <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save opportunity</button>
            @endif
            @if ($opportunityId)
                <x-delete-entry class="px-4 py-2" />
            @endif
        </div>
    </form>
    @if ($record)
        <div class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
            @if ($record->lead)
                <p class="text-sm">Original lead: <a class="text-teal-800" href="{{ route('leads.edit', $record->lead) }}">{{ $record->lead->reference }}</a></p>
            @endif
            <h2 class="mt-4 font-semibold">Timeline</h2>
            <ul class="mt-3 space-y-3 text-sm">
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
                <form wire:submit="saveActivity" class="mt-4 grid gap-2 md:grid-cols-2">
                    <select wire:model="activity.activity_type_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select>
                    <input wire:model="activity.subject" placeholder="Subject" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <textarea wire:model="activity.description" class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm" rows="2"></textarea>
                    <input wire:model="activity.next_follow_up_date" type="date" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg bg-teal-700 px-3 py-2 text-sm text-white">Add activity</button>
                </form>
            @endcan
            <form wire:submit="saveDocument" class="mt-4 flex items-center gap-2">
                <input type="file" wire:model="upload">
                <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Upload proposal</button>
            </form>
            <ul class="mt-2 text-sm">@foreach ($record->documents as $document)<li><a class="text-teal-800" href="{{ route('documents.download', $document) }}">{{ $document->original_name }}</a></li>@endforeach</ul>
            <h3 class="mt-4 font-semibold">Stage history</h3>
            <ul class="mt-2 text-sm">@foreach ($record->statusHistories as $row)<li>{{ $row->from_status ?: 'Created' }} → {{ $row->to_status }}</li>@endforeach</ul>
        </div>
    @endif
</div>
