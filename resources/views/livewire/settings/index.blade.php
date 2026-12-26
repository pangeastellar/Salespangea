<div>
    <h1 class="text-2xl font-semibold">Settings</h1>
    <div class="mt-4 flex gap-2 border-b border-slate-200">
        @can('settings.manage')
            <button type="button" wire:click="$set('tab', 'catalog')" class="border-b-2 px-3 py-2 text-sm font-medium {{ $tab === 'catalog' ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500' }}">Catalog</button>
            <button type="button" wire:click="$set('tab', 'assignment')" class="border-b-2 px-3 py-2 text-sm font-medium {{ $tab === 'assignment' ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500' }}">Lead assignment</button>
        @endcan
        @can('settings.mail')
            <button type="button" wire:click="$set('tab', 'email')" class="border-b-2 px-3 py-2 text-sm font-medium {{ $tab === 'email' ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500' }}">Email</button>
        @endcan
    </div>

    @if ($tab === 'assignment')
        <section class="mt-4 max-w-2xl rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Lead assignment</h2>
            <p class="mt-1 text-sm text-slate-500">Applies to new Meta and CSV leads only. Leads created from New lead keep the owner chosen on that form. When round-robin is off, Meta uses the default owner and CSV requires an owner.</p>
            <form wire:submit="saveLeadAssignment" class="mt-4 space-y-3">
                @forelse ($assignmentUnits as $unit)
                    <label class="flex items-start gap-3 rounded-lg border border-slate-200 px-3 py-3 text-sm">
                        <input type="checkbox" wire:model="roundRobin.{{ $unit->id }}" class="mt-1">
                        <span>
                            <span class="font-medium text-slate-800">{{ $unit->name }}</span>
                            <span class="block text-xs font-normal text-slate-500">Round-robin among Sales Executives in {{ $unit->code }}</span>
                        </span>
                    </label>
                @empty
                    <p class="text-sm text-slate-500">No business units yet.</p>
                @endforelse
                @if ($assignmentUnits->isNotEmpty())
                    <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save</button>
                @endif
            </form>
            @if ($assignmentResult)
                <p class="mt-3 text-sm text-teal-800">{{ $assignmentResult }}</p>
            @endif
        </section>
    @elseif ($tab === 'email')
        <section class="mt-4 max-w-2xl rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Brevo SMTP</h2>
            <p class="mt-1 text-sm text-slate-500">Used for login and password-reset emails. The SMTP key is stored encrypted. Leave it blank to keep the saved value. The from address must be a sender verified in Brevo.</p>
            <form wire:submit="saveMail" class="mt-4 grid gap-3 md:grid-cols-2">
                <label class="flex items-center gap-2 text-sm md:col-span-2">
                    <input type="checkbox" wire:model="mail.is_enabled"> Enable Brevo SMTP
                </label>
                <x-field label="Host" name="mail.host" class="md:col-span-2">
                    <input wire:model="mail.host" placeholder="smtp-relay.brevo.com" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </x-field>
                <x-field label="Port" name="mail.port">
                    <input wire:model="mail.port" type="number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </x-field>
                <x-field label="Encryption" name="mail.encryption">
                    <select wire:model="mail.encryption" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="tls">TLS (port 587)</option>
                        <option value="smtps">SMTPS (port 465)</option>
                        <option value="">None</option>
                    </select>
                </x-field>
                <x-field label="SMTP login" name="mail.username">
                    <input wire:model="mail.username" autocomplete="off" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </x-field>
                <x-field label="SMTP key" name="mail.password">
                    <input wire:model="mail.password" type="password" autocomplete="new-password" placeholder="{{ $mailHasPassword ? 'Saved · leave blank to keep' : 'Required when enabled' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </x-field>
                <x-field label="From address" name="mail.from_address">
                    <input wire:model="mail.from_address" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </x-field>
                <x-field label="From name" name="mail.from_name">
                    <input wire:model="mail.from_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </x-field>
                <div class="flex flex-wrap gap-2 md:col-span-2">
                    <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Save</button>
                    <button type="button" wire:click="sendTestEmail" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Send test email</button>
                </div>
            </form>
            @if ($mailResult)
                <p class="mt-3 text-sm text-slate-700">{{ $mailResult }}</p>
            @endif
        </section>
    @else
        @error('stage') <p class="mt-3 text-sm text-red-600">{{ $message }}</p> @enderror
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Lead stages</h2>
                <form wire:submit="addLeadStage" class="mt-3 flex gap-2"><input wire:model="stageName" placeholder="New stage" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"><button class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Add</button></form>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($leadStages as $stage)
                        <li class="flex items-center justify-between gap-2">
                            <span class="{{ $stage->is_active ? '' : 'text-slate-400' }}">{{ $stage->name }}</span>
                            <span class="flex gap-2 text-xs">
                                <button wire:click="move('lead', {{ $stage->id }}, -1)">Up</button>
                                <button wire:click="move('lead', {{ $stage->id }}, 1)">Down</button>
                                <button wire:click="toggleStage('lead', {{ $stage->id }})">{{ $stage->is_active ? 'Deactivate' : 'Activate' }}</button>
                                @unless ($stage->is_system)<button wire:click="deleteStage('lead', {{ $stage->id }})">Delete</button>@endunless
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Opportunity stages</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($opportunityStages as $stage)
                        <li class="flex items-center justify-between gap-2">
                            <span class="{{ $stage->is_active ? '' : 'text-slate-400' }}">{{ $stage->name }}</span>
                            <span class="flex gap-2 text-xs">
                                <button wire:click="move('opportunity', {{ $stage->id }}, -1)">Up</button>
                                <button wire:click="move('opportunity', {{ $stage->id }}, 1)">Down</button>
                                <button wire:click="toggleStage('opportunity', {{ $stage->id }})">{{ $stage->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Lead sources</h2>
                <form wire:submit="addSource" class="mt-3 flex gap-2"><input wire:model="sourceName" placeholder="New source" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"><button class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Add</button></form>
                <ul class="mt-3 space-y-2 text-sm">@foreach ($sources as $source)<li class="flex justify-between"><span>{{ $source->name }}</span><button wire:click="toggleSource({{ $source->id }})" class="text-xs">{{ $source->is_active ? 'Deactivate' : 'Activate' }}</button></li>@endforeach</ul>
            </section>
            <section class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Custom fields</h2>
                <form wire:submit="addField" class="mt-3 grid gap-2">
                    <select wire:model="field.module" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="lead">Lead</option><option value="account">Account</option><option value="opportunity">Opportunity</option></select>
                    <input wire:model="field.name" placeholder="Field name" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <select wire:model="field.type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="text">Text</option><option value="textarea">Textarea</option><option value="number">Number</option><option value="date">Date</option><option value="select">Select</option></select>
                    <input wire:model="field.options" placeholder="Select options, comma separated" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <label class="text-sm"><input type="checkbox" wire:model="field.is_required"> Required</label>
                    <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Add field</button>
                </form>
                <ul class="mt-3 space-y-2 text-sm">@foreach ($fields as $item)<li class="flex justify-between"><span>{{ $item->module }} · {{ $item->name }} ({{ $item->type }})</span><button wire:click="toggleField({{ $item->id }})" class="text-xs">{{ $item->is_active ? 'Deactivate' : 'Activate' }}</button></li>@endforeach</ul>
            </section>
        </div>
    @endif
</div>
