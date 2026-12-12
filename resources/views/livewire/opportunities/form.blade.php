<div>
    <h1 class="text-2xl font-semibold">{{ $opportunityId ? 'Edit opportunity' : 'New opportunity' }}</h1>
    <form wire:submit="save" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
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
            <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save opportunity</button>
            @if ($opportunityId)
                <x-delete-entry class="px-4 py-2" />
            @endif
        </div>
    </form>
</div>
