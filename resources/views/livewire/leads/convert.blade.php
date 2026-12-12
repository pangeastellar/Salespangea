<div>
    <h1 class="text-2xl font-semibold">Convert {{ $lead->full_name }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ $lead->reference }} stays in the system after conversion. Stage: {{ $lead->stage?->name }}.</p>
    @error('convert') <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p> @enderror
    @error('convert.email') <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p> @enderror
    @error('convert.mobile') <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p> @enderror
    @if ($accountConflict)
        <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $accountConflict }}</p>
    @endif
    @if (! $reviewing)
        <form wire:submit="review" class="mt-4 grid gap-4 rounded-2xl bg-white p-6 shadow-sm md:grid-cols-2">
            @if ($matchedAccount)
                <p class="rounded-lg bg-teal-50 px-3 py-2 text-sm text-teal-900 md:col-span-2">Customer account {{ $matchedAccount->name }} already exists for this email or mobile. The opportunity will be linked to that account.</p>
            @else
                <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700 md:col-span-2">A new customer account will be created from this lead, then the opportunity will be linked to it.</p>
                <x-field label="Existing account" name="form.account_id"><select wire:model.live="form.account_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Create a new account</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select></x-field>
                <x-field label="New account name" name="form.account_name"><input wire:model="form.account_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
            @endif
            @if ($contacts->isNotEmpty())
                <x-field label="Existing contact" name="form.contact_id"><select wire:model="form.contact_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Create a contact from the lead</option>@foreach ($contacts as $contact)<option value="{{ $contact->id }}">{{ $contact->full_name }}</option>@endforeach</select></x-field>
            @endif
            <x-field label="Opportunity name" name="form.name"><input wire:model="form.name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
            <x-field label="Product / brand" name="form.product"><input wire:model="form.product" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
            <x-field label="Deal value" name="form.deal_value"><input wire:model="form.deal_value" type="number" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
            <x-field label="Probability %" name="form.probability"><input wire:model="form.probability" type="number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
            <x-field label="Expected close" name="form.expected_close_date"><input wire:model="form.expected_close_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></x-field>
            <div class="md:col-span-2"><button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white" @disabled($accountConflict)>Review conversion</button></div>
        </form>
    @else
        <div class="mt-4 space-y-2 rounded-2xl bg-white p-6 text-sm shadow-sm">
            <p>Lead {{ $lead->reference }} will be marked Converted and kept, including its activity history.</p>
            <p>Account: {{ $matchedAccount ? $matchedAccount->name : ($form['account_id'] ? 'existing account #'.$form['account_id'] : $form['account_name']) }}</p>
            <p>Contact: {{ $form['contact_id'] ? 'existing contact #'.$form['contact_id'] : $lead->full_name }}</p>
            <p>Opportunity: {{ $form['name'] }} · {{ number_format((float) $form['deal_value'], 0) }} · {{ $form['probability'] }}%</p>
            <div class="flex gap-2 pt-2">
                <button wire:click="$set('reviewing', false)" type="button" class="rounded-lg border border-slate-300 px-4 py-2">Back</button>
                <button wire:click="convert" type="button" class="rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Complete conversion</button>
            </div>
        </div>
    @endif
</div>
