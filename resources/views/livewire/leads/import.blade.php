<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Import leads</h1>
            <p class="text-sm text-slate-500">Upload a Meta Ads CSV or the SalesPangea sample. Created date is required (YYYY-MM-DD or 2026-11-27T23:43:13+05:30). A Meta file still needs Facebook or Instagram as platform.</p>
        </div>
        <a href="{{ route('leads.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Back to leads</a>
    </div>

    <div class="mt-6">
        <a href="{{ route('leads.import.sample') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Download sample CSV</a>
    </div>

    <form wire:submit="save" class="mt-6 grid max-w-xl gap-4 rounded-2xl bg-white p-6 shadow-sm">
        <label class="block text-sm">
            <span class="font-medium text-slate-700">CSV file</span>
            <input type="file" wire:model="file" accept=".csv,.txt,text/csv" class="mt-1 block w-full text-sm">
            @error('file') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
        </label>
        @if ($units->isNotEmpty())
            <label class="block text-sm">
                <span class="font-medium text-slate-700">Business unit</span>
                <select wire:model.live="businessUnitId" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                </select>
                @error('businessUnitId') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
            </label>
        @endif
        <label class="block text-sm">
            <span class="font-medium text-slate-700">Owner</span>
            <span class="mt-1 block text-xs font-normal text-slate-500">
                @if ($lockedOwner)
                    These leads are assigned to you.
                @elseif ($roundRobinEnabled)
                    New rows rotate among Sales Executives in this unit. Choose an owner only if none are available.
                @else
                    Choose an owner. Round-robin is off for this business unit (Settings → Lead assignment).
                @endif
            </span>
            <select wire:model="ownerId" @disabled($lockedOwner) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Select</option>
                @foreach ($owners as $owner)
                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                @endforeach
            </select>
            @error('ownerId') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
        </label>
        <button class="w-fit rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white" wire:loading.attr="disabled">Import</button>
        <p class="text-xs text-slate-500">Sample columns: name, campaign_name, email, mobile, created_date, source, city, description. The sample has one row for each active lead source. Business unit comes from the field above, not from the file.</p>
    </form>

    @if ($result)
        <div class="mt-6 max-w-xl rounded-2xl bg-white p-6 shadow-sm text-sm">
            <h2 class="font-semibold">Import result</h2>
            <ul class="mt-3 space-y-1 text-slate-700">
                <li>{{ $result['created'] }} created</li>
                <li>{{ $result['updated'] }} updated</li>
                <li>{{ $result['duplicates'] }} flagged as duplicates</li>
                <li>{{ count($result['skipped']) }} skipped</li>
            </ul>
            @if ($result['skipped'] !== [])
                <ul class="mt-4 space-y-1 text-amber-800">
                    @foreach ($result['skipped'] as $skip)
                        <li>Row {{ $skip['row'] }}: {{ $skip['reason'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
