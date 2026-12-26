<div>
    <h1 class="text-2xl font-semibold">Meta leads</h1>
    <p class="mt-1 text-sm text-slate-500">One connection for each business unit. Tokens stay in this screen and are stored encrypted.</p>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        @foreach ($units as $unit)
            @php $form = $forms[$unit->id] ?? null; @endphp
            @if ($form)
                <section class="rounded-2xl bg-white p-5 shadow-sm">
                    <h2 class="font-semibold">{{ $unit->name }}</h2>
                    <p class="text-xs text-slate-500">{{ $unit->code }}</p>
                    <form wire:submit="save({{ $unit->id }})" class="mt-4 grid gap-3">
                        <label class="text-sm">App ID
                            <input wire:model="forms.{{ $unit->id }}.app_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                        @error('forms.'.$unit->id.'.app_id') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        <label class="text-sm">App Secret
                            <input wire:model="forms.{{ $unit->id }}.app_secret" type="password" autocomplete="off" placeholder="{{ $form['secret_hint'] ? 'Saved ····'.$form['secret_hint'] : 'Required' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                        @error('forms.'.$unit->id.'.app_secret') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        <label class="text-sm">Graph version
                            <input wire:model="forms.{{ $unit->id }}.graph_version" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                        <label class="text-sm">Page ID
                            <input wire:model="forms.{{ $unit->id }}.page_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                        @error('forms.'.$unit->id.'.page_id') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        <label class="text-sm">Ad Account ID
                            <input wire:model="forms.{{ $unit->id }}.ad_account_id" placeholder="act_123" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                        @error('forms.'.$unit->id.'.ad_account_id') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        <label class="text-sm">System User token
                            <input wire:model="forms.{{ $unit->id }}.access_token" type="password" autocomplete="off" placeholder="{{ $form['token_hint'] ? 'Saved ····'.$form['token_hint'] : 'Required' }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <span class="mt-1 block text-xs text-slate-500">Lead forms use a Page token taken from this System User. Assign the System User to the Facebook Page with the Leads access task.</span>
                        </label>
                        @error('forms.'.$unit->id.'.access_token') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        <label class="text-sm">Default owner
                            <span class="mt-1 block text-xs font-normal text-slate-500">
                                @if ($unit->assignsLeadsRoundRobin())
                                    New Meta leads rotate among Sales Executives in this unit. This owner is used only if none are available.
                                @else
                                    New Meta leads are assigned to this owner. Turn on round-robin for this unit in Settings → Lead assignment to rotate among Sales Executives.
                                @endif
                            </span>
                            <select wire:model="forms.{{ $unit->id }}.default_owner_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Select</option>
                                @foreach ($owners->where('business_unit_id', $unit->id) as $owner)
                                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        @error('forms.'.$unit->id.'.default_owner_id') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="forms.{{ $unit->id }}.is_enabled"> Enable the four daily imports
                        </label>
                        @if ($form['verify_token'])
                            <p class="text-xs text-slate-500">Webhook verify token: <span class="font-mono">{{ $form['verify_token'] }}</span></p>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            @canany(['meta.create', 'meta.edit', 'meta.manage'])
                                <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Save</button>
                            @endcanany
                            @canany(['meta.edit', 'meta.manage'])
                                <button type="button" wire:click="testConnection({{ $unit->id }})" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Test connection</button>
                                <button type="button" wire:click="syncNow({{ $unit->id }})" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Sync now</button>
                            @endcanany
                        </div>
                    </form>
                    @if (! empty($results[$unit->id]))
                        <p class="mt-3 text-sm text-slate-700">{{ $results[$unit->id] }}</p>
                    @endif
                    @if ($connections->get($unit->id)?->last_error)
                        <p class="mt-2 text-sm text-red-700">{{ $connections->get($unit->id)->last_error }}</p>
                    @endif
                    @if ($connections->get($unit->id)?->last_synced_at)
                        <p class="mt-2 text-xs text-slate-500">Last sync {{ $connections->get($unit->id)->last_synced_at->timezone('Asia/Kolkata')->format('d M Y H:i') }} IST</p>
                    @endif
                </section>
            @endif
        @endforeach
    </div>

    <section class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Campaigns</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse ($campaigns as $campaign)
                <li class="flex flex-wrap items-center justify-between gap-2">
                    <span>{{ $campaign->name }} <span class="text-slate-400">{{ $campaign->effective_status }}</span></span>
                    @if ($campaign->name_flag)
                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ str_replace('_', ' ', $campaign->name_flag) }}</span>
                    @endif
                </li>
            @empty
                <li class="text-slate-500">No campaigns synced yet.</li>
            @endforelse
        </ul>
    </section>

    <section class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Needs review</h2>
        <ul class="mt-3 space-y-3 text-sm">
            @forelse ($reviews as $review)
                <li class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <p class="font-medium">{{ $review->reason === 'split_match' ? 'Email and mobile match different leads' : 'Campaign name needs a check' }}</p>
                        <p class="text-slate-500">{{ $review->businessUnit?->code }} · {{ $review->campaign_name ?: 'No campaign name' }}</p>
                        <p class="mt-1">
                            @if ($review->lead) <a class="text-teal-800 underline" href="{{ route('leads.edit', $review->lead) }}">{{ $review->lead->reference }}</a> @endif
                            @if ($review->emailLead) <a class="text-teal-800 underline" href="{{ route('leads.edit', $review->emailLead) }}">Email {{ $review->emailLead->reference }}</a> @endif
                            @if ($review->mobileLead) <a class="text-teal-800 underline" href="{{ route('leads.edit', $review->mobileLead) }}">Mobile {{ $review->mobileLead->reference }}</a> @endif
                        </p>
                    </div>
                    @canany(['meta.edit', 'meta.manage'])
                        <button wire:click="resolveReview({{ $review->id }})" class="text-xs">Mark reviewed</button>
                    @endcanany
                </li>
            @empty
                <li class="text-slate-500">Nothing waiting.</li>
            @endforelse
        </ul>
    </section>
</div>
