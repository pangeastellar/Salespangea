@props(['label', 'name'])
<div class="block text-sm">
    <span class="font-medium text-slate-700">{{ $label }}</span>
    <div class="mt-1">{{ $slot }}</div>
    @error($name)
        <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
    @enderror
</div>
