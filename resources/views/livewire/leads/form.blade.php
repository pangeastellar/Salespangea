<div>
    <h1 class="text-2xl font-semibold">{{ $leadId ? 'Edit lead' : 'New lead' }}</h1>
    <form wire:submit="save" class="mt-6 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
        <x-field label="First name" name="lead.first_name"><input wire:model="lead.first_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Last name" name="lead.last_name"><input wire:model="lead.last_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Company" name="lead.company_name"><input wire:model="lead.company_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Email" name="lead.email"><input wire:model="lead.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Mobile" name="lead.mobile"><input wire:model="lead.mobile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Alternate mobile" name="lead.alternate_mobile"><input wire:model="lead.alternate_mobile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Country" name="lead.country"><input wire:model="lead.country" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="State" name="lead.state"><input wire:model="lead.state" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="City" name="lead.city"><input wire:model="lead.city" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Job title" name="lead.job_title"><input wire:model="lead.job_title" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Address" name="lead.address"><input wire:model="lead.address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Source" name="lead.lead_source_id"><select wire:model="lead.lead_source_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($sources as $source)<option value="{{ $source->id }}">{{ $source->name }}</option>@endforeach</select></x-field>
        <x-field label="Campaign" name="lead.lead_campaign"><input wire:model="lead.lead_campaign" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        @if ($units->isNotEmpty())
            <x-field label="Business unit" name="lead.business_unit_id"><select wire:model="lead.business_unit_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></x-field>
        @endif
        <x-field label="Assigned to" name="lead.owner_id">
            <select wire:model="lead.owner_id" @disabled($lockedOwner) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach</select>
        </x-field>
        <x-field label="Stage" name="lead.lead_stage_id"><select wire:model="lead.lead_stage_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($stages as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select></x-field>
        <x-field label="Priority" name="lead.priority"><select wire:model="lead.priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach (['low','medium','high','urgent'] as $item)<option value="{{ $item }}">{{ ucfirst($item) }}</option>@endforeach</select></x-field>
        <x-field label="Industry" name="lead.industry_id"><select wire:model="lead.industry_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($industries as $industry)<option value="{{ $industry->id }}">{{ $industry->name }}</option>@endforeach</select></x-field>
        <x-field label="Interested brand" name="lead.interested_brand"><input wire:model="lead.interested_brand" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Expected investment" name="lead.expected_investment"><input wire:model="lead.expected_investment" type="number" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Next follow-up" name="lead.next_follow_up_date"><input wire:model="lead.next_follow_up_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <div class="md:col-span-2"><x-field label="Will this be your first venture" name="lead.first_venture"><textarea wire:model="lead.first_venture" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
        <div class="md:col-span-2"><x-field label="Description" name="lead.description"><textarea wire:model="lead.description" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
        @foreach ($definitions as $definition)
            <x-field :label="$definition->name" :name="'custom.'.$definition->id">
                @if ($definition->type === 'textarea')
                    <textarea wire:model="custom.{{ $definition->id }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                @elseif ($definition->type === 'select')
                    <select wire:model="custom.{{ $definition->id }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($definition->options ?? [] as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</select>
                @else
                    <input wire:model="custom.{{ $definition->id }}" type="{{ $definition->type === 'number' ? 'number' : ($definition->type === 'date' ? 'date' : 'text') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @endif
            </x-field>
        @endforeach
        @error('lead.email')
            <label class="md:col-span-2 flex items-center gap-2 text-sm text-amber-800"><input type="checkbox" wire:model="confirmDuplicate"> I have reviewed the duplicate and still want to save this lead.</label>
        @enderror
        <div class="flex flex-wrap gap-2 md:col-span-2">
            <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save lead</button>
            @if ($leadId)
                <x-delete-entry class="px-4 py-2" />
            @endif
        </div>
    </form>
</div>
