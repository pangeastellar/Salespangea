@props(['label', 'name'])
<label class="block text-sm">
    <span class="font-medium text-slate-700">{{ $label }}</span>
    <span class="mt-1 block">{{ $slot }}</span>
    @error($name)
        <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
    @enderror
</label>
