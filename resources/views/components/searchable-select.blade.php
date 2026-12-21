@props([
    'options' => [],
    'placeholder' => 'Select',
])

@php
    $options = collect($options)->values()->all();
@endphp

<div
    {{ $attributes->whereStartsWith('wire:model')->merge(['class' => 'sp-combobox']) }}
    x-data="{
        open: false,
        query: '',
        highlight: 0,
        selected: '',
        options: {{ \Illuminate\Support\Js::from($options) }},
        placeholder: {{ \Illuminate\Support\Js::from($placeholder) }},
        filtered() {
            const query = this.query.trim().toLowerCase();
            if (query === '') {
                return this.options;
            }

            return this.options.filter((option) => option.label.toLowerCase().includes(query));
        },
        selectedLabel() {
            const match = this.options.find((option) => String(option.id) === String(this.selected));

            return match ? match.label : '';
        },
        show() {
            this.open = true;
            this.query = '';
            this.highlight = Math.max(this.filtered().findIndex((option) => String(option.id) === String(this.selected)), 0);
            this.$nextTick(() => this.$refs.search.focus());
        },
        hide() {
            this.open = false;
            this.query = '';
        },
        toggle() {
            this.open ? this.hide() : this.show();
        },
        move(delta) {
            const items = this.filtered();
            if (items.length === 0) {
                return;
            }
            this.highlight = (this.highlight + delta + items.length) % items.length;
            this.$nextTick(() => this.$refs.list?.querySelector('[data-active]')?.scrollIntoView({ block: 'nearest' }));
        },
        choose(id) {
            this.selected = id === '' || id === null ? '' : id;
            this.hide();
        },
        chooseHighlighted() {
            const option = this.filtered()[this.highlight];
            if (option) {
                this.choose(option.id);
            }
        },
    }"
    x-modelable="selected"
    @keydown.escape.window="hide()"
    @click.outside="hide()"
>
    <button type="button" class="sp-combobox-trigger" @click="toggle()" :aria-expanded="open.toString()">
        <span class="sp-combobox-value" :class="selectedLabel() ? 'is-selected' : ''" x-text="selectedLabel() || placeholder"></span>
        <svg class="sp-combobox-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" width="16" height="16">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 10.94l3.71-3.71a.75.75 0 1 1 1.06 1.06l-4.24 4.24a.75.75 0 0 1-1.06 0L5.21 8.29a.75.75 0 0 1 .02-1.08Z" clip-rule="evenodd"/>
        </svg>
    </button>
    <div wire:ignore class="sp-combobox-menu" x-cloak x-show="open">
        <div class="sp-combobox-search">
            <input
                x-ref="search"
                type="text"
                x-model="query"
                @keydown.arrow-down.prevent="move(1)"
                @keydown.arrow-up.prevent="move(-1)"
                @keydown.enter.prevent="chooseHighlighted()"
                placeholder="Search name, type, or mobile"
                autocomplete="off"
            >
        </div>
        <ul x-ref="list" class="sp-combobox-options" role="listbox">
            <li>
                <button type="button" class="is-placeholder" @click="choose('')">{{ $placeholder }}</button>
            </li>
            <template x-for="(option, index) in filtered()" :key="option.id">
                <li>
                    <button
                        type="button"
                        :class="{ 'is-active': index === highlight, 'is-current': String(option.id) === String(selected) }"
                        :data-active="index === highlight ? true : null"
                        @click="choose(option.id)"
                        @mouseenter="highlight = index"
                        x-text="option.label"
                    ></button>
                </li>
            </template>
            <li x-show="filtered().length === 0" class="sp-combobox-empty">No matches.</li>
        </ul>
    </div>
</div>
