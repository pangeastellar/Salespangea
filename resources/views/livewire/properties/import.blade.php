<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Import properties</h1>
            <p class="text-sm text-slate-500">Upload a CSV or Excel file. The first row must use the database field names. The reference, business unit, and owner are taken from the agent.</p>
        </div>
        <a href="{{ route('properties.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Back to properties</a>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('properties.import.sample', 'csv') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Download sample CSV</a>
        <a href="{{ route('properties.import.sample', 'xlsx') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Download sample Excel</a>
    </div>

    <form wire:submit="save" class="mt-6 grid max-w-xl gap-4 rounded-2xl bg-white p-6 shadow-sm">
        <label class="block text-sm">
            <span class="font-medium text-slate-700">CSV or Excel file</span>
            <input type="file" wire:model="file" accept=".csv,.txt,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="mt-1 block w-full text-sm">
            @error('file') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
        </label>
        <button class="w-fit rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white" wire:loading.attr="disabled">Import</button>
    </form>

    @if ($result)
        <div class="mt-6 max-w-xl rounded-2xl bg-white p-6 text-sm shadow-sm">
            <h2 class="font-semibold">Import result</h2>
            <ul class="mt-3 space-y-1 text-slate-700">
                <li>{{ $result['created'] }} created</li>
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

    <div class="mt-6 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-3 py-3">Field</th>
                    <th class="px-3 py-3">Required</th>
                    <th class="px-3 py-3">Accepted values</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($fields as $name => $field)
                    <tr>
                        <td class="px-3 py-3 font-medium">{{ $name }}</td>
                        <td class="px-3 py-3">{{ $field['required'] ? 'Yes' : 'No' }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ $field['hint'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
