<div>
    <h1 class="text-2xl font-semibold">{{ $accountId ? 'Edit account' : 'New account' }}</h1>
    @if ($duplicate)
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">An account named {{ $duplicate->name }} ({{ $duplicate->reference }}) already exists in this business unit. You can still save if this is a different customer.</p>
    @endif
    <form wire:submit="save" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
        <x-field label="Account name" name="account.name"><input wire:model.live.debounce.400ms="account.name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Company" name="account.company_name"><input wire:model="account.company_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Type" name="account.account_type_id"><select wire:model="account.account_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select></x-field>
        <x-field label="Industry" name="account.industry_id"><select wire:model="account.industry_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Select</option>@foreach ($industries as $industry)<option value="{{ $industry->id }}">{{ $industry->name }}</option>@endforeach</select></x-field>
        <x-field label="Email" name="account.email"><input wire:model="account.email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Mobile" name="account.mobile"><input wire:model="account.mobile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Alternate number" name="account.alternate_mobile"><input wire:model="account.alternate_mobile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Website" name="account.website"><input wire:model="account.website" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="GST" name="account.gst_number"><input wire:model="account.gst_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="PAN" name="account.pan_number"><input wire:model="account.pan_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="City" name="account.city"><input wire:model="account.city" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="State" name="account.state"><input wire:model="account.state" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Country" name="account.country"><input wire:model="account.country" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        <x-field label="Address" name="account.address"><input wire:model="account.address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        @if ($units->isNotEmpty())
            <x-field label="Business unit" name="account.business_unit_id"><select wire:model.live="account.business_unit_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></x-field>
        @endif
        <x-field label="Owner" name="account.owner_id"><select wire:model="account.owner_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">@foreach ($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach</select></x-field>
        <div class="md:col-span-2"><x-field label="Description" name="account.description"><textarea wire:model="account.description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea></x-field></div>
        @foreach ($definitions as $definition)
            <x-field :label="$definition->name" :name="'custom.'.$definition->id"><input wire:model="custom.{{ $definition->id }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
        @endforeach
        <div class="flex flex-wrap gap-2 md:col-span-2">
            @if ($canEdit)
                <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save account</button>
            @endif
            @if ($accountId)
                <x-delete-entry class="px-4 py-2" />
            @endif
        </div>
    </form>
    @if ($record)
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Contacts</h2>
                <ul class="mt-2 space-y-1 text-sm">@foreach ($record->contacts as $existing)<li>{{ $existing->full_name }} {{ $existing->is_primary ? '(primary)' : '' }} · {{ $existing->email }}</li>@endforeach</ul>
                @can('contacts.create')
                    <form wire:submit="addContact" class="mt-3 space-y-2">
                        <input wire:model="contact.first_name" placeholder="First name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input wire:model="contact.email" placeholder="Email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input wire:model="contact.mobile" placeholder="Mobile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="contact.is_primary"> Primary</label>
                        <button class="rounded-lg bg-teal-700 px-3 py-2 text-sm text-white">Add contact</button>
                    </form>
                @endcan
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm text-sm">
                <h2 class="font-semibold">Related</h2>
                <p class="mt-2 text-slate-500">Leads</p>
                @foreach ($record->leads as $lead)<a class="block text-teal-800" href="{{ route('leads.edit', $lead) }}">{{ $lead->full_name }}</a>@endforeach
                <p class="mt-3 text-slate-500">Opportunities</p>
                @foreach ($record->opportunities as $opportunity)<a class="block text-teal-800" href="{{ route('opportunities.edit', $opportunity) }}">{{ $opportunity->name }}</a>@endforeach
            </div>
        </div>
    @endif
</div>
