@props([
    'options' => [],
    'placeholder' => 'Select',
])

@php
    $options = collect($options)->values()->all();
@endphp

<div
    {{ $attributes->whereStartsWith('wire:model')->merge(['class' => 'relative']) }}
    x-data="{
        open: false,
        query: '',
        highlight: 0,
        selected: '',
        options: {{ \Illuminate\Support\Js::from($options) }},
        placeholder: {{ \Illuminate\Support\Js::from($placeholder) }},
        get filtered() {
            const query = this.query.trim().toLowerCase();
            if (query === '') {
                return this.options;
            }

            return this.options.filter((option) => option.label.toLowerCase().includes(query));
        },
        get selectedLabel() {
            const match = this.options.find((option) => String(option.id) === String(this.selected));

            return match ? match.label : '';
        },
        show() {
            this.open = true;
            this.query = '';
            this.highlight = this.filtered.findIndex((option) => String(option.id) === String(this.selected));
            if (this.highlight < 0) {
                this.highlight = 0;
            }
            this.$nextTick(() => this.$refs.search.focus());
        },
        hide() {
            this.open = false;
            this.query = '';
        },
        move(delta) {
            const count = this.filtered.length;
            if (count === 0) {
                return;
            }
            this.highlight = (this.highlight + delta + count) % count;
            this.$nextTick(() => {
                const item = this.$refs.list?.querySelector('[data-active]');
                item?.scrollIntoView({ block: 'nearest' });
            });
        },
        choose(id) {
            this.selected = id === '' || id === null ? '' : id;
            this.hide();
        },
        chooseHighlighted() {
            const option = this.filtered[this.highlight];
            if (option) {
                this.choose(option.id);
            }
        },
    }"
    x-modelable="selected"
    @keydown.escape.window="hide()"
>
    <button
        type="button"
        class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-sm"
        @click="open ? hide() : show()"
        :aria-expanded="open"
    >
        <span class="min-w-0 truncate" :class="selectedLabel ? 'text-slate-900' : 'text-slate-400'" x-text="selectedLabel || placeholder"></span>
        <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 10.94l3.71-3.71a.75.75 0 1 1 1.06 1.06l-4.24 4.24a.75.75 0 0 1-1.06 0L5.21 8.29a.75.75 0 0 1 .02-1.08Z" clip-rule="evenodd"/></svg>
    </button>
    <div
        wire:ignore
        x-cloak
        x-show="open"
        x-transition.opacity.duration.100ms
        @click.outside="hide()"
        class="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-slate-300 bg-white shadow-lg"
    >
        <div class="border-b border-slate-200 p-2">
            <input
                x-ref="search"
                type="text"
                x-model="query"
                @keydown.arrow-down.prevent="move(1)"
                @keydown.arrow-up.prevent="move(-1)"
                @keydown.enter.prevent="chooseHighlighted()"
                placeholder="Search name, type, or mobile"
                class="w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm"
                autocomplete="off"
            >
        </div>
        <ul x-ref="list" class="max-h-[28rem] overflow-y-auto py-1 text-sm" role="listbox">
            <li>
                <button type="button" class="block w-full px-3 py-2 text-left text-slate-500 hover:bg-slate-50" @click="choose('')">{{ $placeholder }}</button>
            </li>
            <template x-for="(option, index) in filtered" :key="option.id">
                <li>
                    <button
                        type="button"
                        class="block w-full px-3 py-2 text-left hover:bg-teal-50"
                        :class="{
                            'bg-teal-50': index === highlight,
                            'font-medium text-teal-900': String(option.id) === String(selected),
                        }"
                        :data-active="index === highlight ? true : null"
                        @click="choose(option.id)"
                        @mouseenter="highlight = index"
                        x-text="option.label"
                    ></button>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-3 py-2 text-slate-500">No matches.</li>
        </ul>
    </div>
</div>
