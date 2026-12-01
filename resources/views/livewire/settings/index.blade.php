<div>
    <h1 class="text-2xl font-semibold">Settings</h1>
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
</div>
