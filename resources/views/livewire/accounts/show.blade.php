<div>
    <div class="flex items-start justify-between">
        <div>
            <p class="text-xs font-semibold text-teal-700">{{ $account->reference }} · {{ $account->businessUnit?->code }}</p>
            <h1 class="text-2xl font-semibold">{{ $account->name }}</h1>
            <p class="text-sm text-slate-500">{{ $account->type?->name }} · {{ $account->owner?->name }}</p>
        </div>
        @can('update', $account)<a href="{{ route('accounts.edit', $account) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Edit</a>@endcan
    </div>
    <div class="mt-4 grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl bg-white p-5 shadow-sm md:col-span-1 text-sm space-y-1">
            <p>{{ $account->email }}</p><p>{{ $account->mobile }}</p><p>{{ $account->city }} {{ $account->state }}</p><p>{{ $account->website }}</p><p class="text-slate-500">{{ $account->description }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Contacts</h2>
            <ul class="mt-2 space-y-1 text-sm">@foreach ($account->contacts as $contact)<li>{{ $contact->full_name }} {{ $contact->is_primary ? '(primary)' : '' }} · {{ $contact->email }}</li>@endforeach</ul>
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
            @foreach ($account->leads as $lead)<a class="block text-teal-800" href="{{ route('leads.show', $lead) }}">{{ $lead->full_name }}</a>@endforeach
            <p class="mt-3 text-slate-500">Opportunities</p>
            @foreach ($account->opportunities as $opportunity)<a class="block text-teal-800" href="{{ route('opportunities.show', $opportunity) }}">{{ $opportunity->name }}</a>@endforeach
            <p class="mt-3 text-slate-500">Recent activity</p>
            @foreach ($account->activities->take(5) as $activity)<p>{{ $activity->subject }}</p>@endforeach
        </div>
    </div>
</div>
