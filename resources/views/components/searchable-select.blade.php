@props([
    'options' => [],
    'placeholder' => 'Select',
])

@php
    $options = collect($options)->values()->all();
@endphp

<style>
    .sp-combobox { position: relative; width: 100%; }
    .sp-combobox-trigger {
        display: flex;
        width: 100%;
        min-height: 40px;
        max-height: 40px;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        box-sizing: border-box;
        margin: 0;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        padding: 8px 12px;
        text-align: left;
        font-size: 14px;
        line-height: 20px;
        color: inherit;
        cursor: pointer;
    }
    .sp-combobox-value {
        display: block;
        min-width: 0;
        flex: 1 1 auto;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: #94a3b8;
    }
    .sp-combobox-value.is-selected { color: #0f172a; }
    .sp-combobox-chevron {
        display: block;
        width: 0;
        height: 0;
        flex: 0 0 auto;
        border-left: 5px solid transparent;
        border-right: 5px solid transparent;
        border-top: 6px solid #94a3b8;
    }
    .sp-combobox-menu {
        position: absolute;
        top: calc(100% + 4px);
        right: 0;
        left: 0;
        z-index: 80;
        display: none !important;
        max-height: 240px;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 10px 15px -3px rgb(15 23 42 / 0.12);
    }
    .sp-combobox-menu.is-open { display: flex !important; }
    .sp-combobox-search {
        flex: 0 0 auto;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px;
    }
    .sp-combobox-search input {
        display: block;
        width: 100%;
        box-sizing: border-box;
        margin: 0;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 6px 12px;
        font-size: 14px;
        line-height: 20px;
    }
    .sp-combobox-options {
        min-height: 0;
        flex: 1 1 auto;
        margin: 0;
        overflow-x: hidden;
        overflow-y: auto;
        list-style: none;
        padding: 4px 0;
        max-height: 180px;
    }
    .sp-combobox-options li { margin: 0; padding: 0; }
    .sp-combobox-options button {
        display: block;
        width: 100%;
        box-sizing: border-box;
        margin: 0;
        border: 0;
        background: transparent;
        padding: 8px 12px;
        text-align: left;
        font-size: 14px;
        line-height: 20px;
        color: #0f172a;
        cursor: pointer;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sp-combobox-options button.is-placeholder { color: #64748b; }
    .sp-combobox-options button.is-active,
    .sp-combobox-options button:hover { background: #f0fdfa; }
    .sp-combobox-options button.is-current { font-weight: 600; color: #134e4a; }
    .sp-combobox-empty { padding: 8px 12px; color: #64748b; font-size: 14px; }
</style>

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
        <span class="sp-combobox-chevron" aria-hidden="true"></span>
    </button>
    <div wire:ignore class="sp-combobox-menu" x-cloak :class="open ? 'is-open' : ''">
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
