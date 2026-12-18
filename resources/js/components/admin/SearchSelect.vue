<script setup lang="ts">
import { onClickOutside } from '@vueuse/core';
import { X } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

type Option = { id: number; name: string };

/** Lista con buscador (ignora acentos y el orden de las palabras). */
const props = defineProps<{ options: Option[]; placeholder?: string }>();
const model = defineModel<number | null>();

const root = ref<HTMLElement | null>(null);
const list = ref<HTMLElement | null>(null);
const open = ref(false);
const query = ref('');
const active = ref(0);

const normalize = (text: string) =>
    text
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase();
const indexed = computed(() => props.options.map((o) => ({ ...o, key: normalize(o.name) })));
const selected = computed(() => props.options.find((o) => o.id === model.value) ?? null);
const matches = computed(() => {
    const terms = normalize(query.value).split(/\s+/).filter(Boolean);

    return indexed.value.filter((o) => terms.every((t) => o.key.includes(t))).slice(0, 60);
});

const close = () => {
    open.value = false;
    query.value = '';
};
const pick = (option: Option) => {
    model.value = option.id;
    close();
};
const move = (step: number) => {
    open.value = true;
    active.value = Math.max(0, Math.min(matches.value.length - 1, active.value + step));
    void nextTick(() => list.value?.children[active.value]?.scrollIntoView({ block: 'nearest' }));
};
const enter = () => {
    if (open.value && matches.value[active.value]) {
        pick(matches.value[active.value]);
    }
};

watch(query, () => (active.value = 0));
onClickOutside(root, close);
</script>

<template>
    <div ref="root" class="search-select">
        <input
            type="text"
            role="combobox"
            autocomplete="off"
            class="admin-form-input"
            :aria-expanded="open"
            :placeholder="selected?.name ?? placeholder ?? 'Buscar…'"
            :value="open ? query : (selected?.name ?? '')"
            @focus="open = true"
            @input="((query = ($event.target as HTMLInputElement).value), (open = true))"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.enter.prevent="enter"
            @keydown.esc="close"
            @keydown.tab="close"
        />
        <button v-if="selected" type="button" class="clear" title="Quitar" @click.prevent="((model = null), close())"><X :size="14" /></button>

        <ul v-if="open" ref="list" role="listbox">
            <li
                v-for="(o, i) in matches"
                :key="o.id"
                role="option"
                :aria-selected="o.id === model"
                :class="{ active: i === active }"
                @mousedown.prevent
                @click.prevent="pick(o)"
                @mousemove="active = i"
            >
                {{ o.name }}
            </li>
            <li v-if="!matches.length" class="none">Sin resultados</li>
        </ul>
    </div>
</template>

<style scoped>
.search-select {
    position: relative;
}

.search-select .admin-form-input {
    width: 100%;
    padding-right: 36px;
}

.clear {
    position: absolute;
    top: 50%;
    right: 10px;
    display: flex;
    padding: 4px;
    border-radius: 6px;
    color: var(--sc-page-text-secondary);
    transform: translateY(-50%);
}

.clear:hover {
    background: #eef2f7;
}

ul {
    position: absolute;
    z-index: 30;
    top: calc(100% + 4px);
    right: 0;
    left: 0;
    max-height: 260px;
    margin: 0;
    padding: 5px;
    overflow-y: auto;
    border: 1px solid var(--sc-page-border);
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 14px 34px rgba(24, 41, 98, 0.14);
    list-style: none;
}

li {
    padding: 8px 10px;
    border-radius: 7px;
    color: var(--sc-page-text);
    font-size: 13px;
    font-weight: 400;
    cursor: pointer;
}

li.active {
    background: #eaf3ff;
}

li.none {
    color: var(--sc-page-text-secondary);
    cursor: default;
}
</style>
