<script setup lang="ts">
import { computed } from 'vue';

import { money, num } from '@/lib/format';
import { niceTicks } from '@/lib/ticks';

/** Lo cobrado con cada forma de pago, en barras horizontales. */
const props = defineProps<{ rows: { name: string; code: string; count: number; total: number }[]; empty: string }>();

const ticks = computed(() =>
    niceTicks(
        props.rows.map((r) => r.total),
        3,
    ),
);
const top = computed(() => ticks.value[ticks.value.length - 1]);
const sum = computed(() => props.rows.reduce((total, r) => total + r.total, 0));
const detail = (r: { count: number; total: number }) =>
    `${num(r.count)} ${r.count === 1 ? 'pago' : 'pagos'} · ${(sum.value ? (r.total / sum.value) * 100 : 0).toFixed(0)}%`;
const short = (t: number) => (t >= 1000 ? `$${num(t / 1000)} mil` : `$${num(t)}`);
</script>

<template>
    <p v-if="!rows.length" class="none">{{ empty }}.</p>
    <div v-else class="chart">
        <div class="plot">
            <i v-for="t in ticks" :key="t" class="rule" :class="{ base: t === 0 }" :style="{ left: (t / top) * 100 + '%' }" />
            <div v-for="r in rows" :key="r.code" class="row" :title="`${r.name}: ${money(r.total)} · ${detail(r)}`">
                <div class="text">
                    <span>{{ r.name }}</span>
                    <strong>{{ money(r.total) }}</strong>
                </div>
                <span class="fill" :style="{ width: (r.total / top) * 100 + '%' }" />
                <small>{{ detail(r) }}</small>
            </div>
        </div>
        <div class="axis" aria-hidden="true">
            <span v-for="t in ticks" :key="t" :style="{ left: (t / top) * 100 + '%' }">{{ short(t) }}</span>
        </div>
    </div>
</template>

<style scoped>
.chart {
    padding: 4px 32px 20px 20px;
}

.plot {
    position: relative;
    padding-bottom: 6px;
}

.rule {
    position: absolute;
    top: 0;
    bottom: 0;
    border-left: 1px solid #edf1f5;
}

.rule.base {
    border-color: #b9c3cf;
}

.row {
    position: relative;
    padding: 10px 0;
}

.text {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 0 10px;
    padding: 0 0 5px 8px;
    font-size: 13px;
}

.text strong {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

.fill {
    display: block;
    min-width: 2px;
    height: 22px;
    border-radius: 0 4px 4px 0;
    background: #3d93cf;
}

.row:hover .fill {
    background: #2f7fb8;
}

small,
.none,
.axis {
    color: #5d6680;
    font-size: 12px;
}

small {
    display: block;
    padding: 5px 0 0 8px;
}

.axis {
    position: relative;
    height: 16px;
    margin-top: 4px;
    font-size: 11px;
}

.axis span {
    position: absolute;
    white-space: nowrap;
    transform: translateX(-50%);
}

.axis span:first-child {
    transform: none;
}

.none {
    margin: 0;
    padding: 2px 20px 20px;
    font-size: 13px;
}
</style>
