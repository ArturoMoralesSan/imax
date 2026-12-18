<script setup lang="ts">
import { computed, ref } from 'vue';

type Row = { id: number | string; name: string; value: number; label: string; sub?: string; pdf?: string };

/** Desglose compacto: nombre, cantidad y una línea proporcional al mayor, o al total si se indica. */
const props = withDefaults(defineProps<{ rows: Row[]; empty: string; limit?: number; total?: number }>(), { limit: 6, total: undefined });

const all = ref(false);
const max = computed(() => props.total ?? Math.max(...props.rows.map((r) => r.value), 0));
const visible = computed(() => (all.value ? props.rows : props.rows.slice(0, props.limit)));
</script>

<template>
    <div>
        <p v-if="!rows.length" class="none">{{ empty }}.</p>
        <ul v-else>
            <li v-for="r in visible" :key="r.id">
                <div class="line">
                    <span class="name">{{ r.name }}</span>
                    <a v-if="r.pdf" :href="r.pdf" target="_blank" :aria-label="`PDF de ${r.name}`">PDF</a>
                    <span class="value">{{ r.label }}</span>
                </div>
                <div class="track"><i :style="{ width: (max ? (r.value / max) * 100 : 0) + '%' }" /></div>
                <small v-if="r.sub">{{ r.sub }}</small>
            </li>
        </ul>
        <button v-if="rows.length > limit" type="button" @click="all = !all">{{ all ? 'Ver menos' : `Ver los ${rows.length}` }}</button>
    </div>
</template>

<style scoped>
ul {
    margin: 0;
    padding: 0 20px 18px;
    list-style: none;
}

li {
    padding: 8px 0;
}

.line {
    display: flex;
    align-items: baseline;
    gap: 10px;
    font-size: 13px;
}

.name {
    flex: 1;
    min-width: 0;
}

.value {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

a,
button {
    color: #1f6fa8;
    font-size: 12px;
    cursor: pointer;
}

a:hover,
button:hover {
    text-decoration: underline;
}

button {
    margin: -6px 20px 18px;
    font-size: 13px;
}

.track {
    height: 4px;
    margin-top: 6px;
    background: #eaf3fa;
}

.track i {
    display: block;
    height: 100%;
    border-radius: 0 2px 2px 0;
    background: #3d93cf;
}

small {
    display: block;
    margin-top: 4px;
    color: #5d6680;
    font-size: 12px;
}

.none {
    margin: 0;
    padding: 2px 20px 20px;
    color: #5d6680;
    font-size: 13px;
}
</style>
