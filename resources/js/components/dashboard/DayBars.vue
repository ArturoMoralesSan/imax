<script setup lang="ts">
import { computed, ref } from 'vue';

import { money, num } from '@/lib/format';
import { niceTicks } from '@/lib/ticks';

type Point = { label: string; services: number; total: number };

const props = defineProps<{ points: Point[]; lastDays?: boolean }>();

const views = [
    { key: 'total', label: 'Ingresos' },
    { key: 'services', label: 'Servicios' },
    { key: 'table', label: 'Tabla' },
] as const;
const view = ref<(typeof views)[number]['key']>('total');
const value = (p: Point) => (view.value === 'services' ? p.services : p.total);
const servicesLabel = (n: number) => `${num(n)} ${n === 1 ? 'servicio' : 'servicios'}`;

const ticks = computed(() => niceTicks(props.points.map(value), 4, view.value === 'services'));
const top = computed(() => ticks.value[ticks.value.length - 1]);

// Como mucho unas 10 fechas en el eje, para que no se encimen.
const every = computed(() => Math.ceil(props.points.length / 10));
const best = computed(() => props.points.reduce((a, p) => (p.total > a.total ? p : a), props.points[0]));
const hover = ref<number | null>(null);
const active = computed(() => (hover.value === null ? null : (props.points[hover.value] ?? null)));
const tipLeft = computed(() => Math.min(88, Math.max(12, (((hover.value ?? 0) + 0.5) / props.points.length) * 100)));
</script>

<template>
    <section>
        <div class="head">
            <div>
                <h2>Ingresos por día<template v-if="lastDays"> · últimos {{ points.length }} días</template></h2>
                <p v-if="!points.some((p) => p.services > 0)">Sin servicios en estos días</p>
                <p v-else-if="best.total > 0">El mejor fue el {{ best.label }} con {{ money(best.total) }}</p>
            </div>
            <div class="views">
                <button v-for="v in views" :key="v.key" type="button" :aria-pressed="view === v.key" @click="view = v.key">{{ v.label }}</button>
            </div>
        </div>

        <div v-if="view === 'table'" class="scroll">
            <table>
                <thead>
                    <tr><th>Día</th><th>Servicios</th><th>Promedio</th><th>Ingresos</th></tr>
                </thead>
                <tbody>
                    <tr v-for="p in points.filter((x) => x.services > 0)" :key="p.label">
                        <td>{{ p.label }}</td>
                        <td>{{ num(p.services) }}</td>
                        <td>{{ money(p.total / p.services) }}</td>
                        <td>{{ money(p.total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else class="chart" role="img" :aria-label="`${view === 'services' ? 'Servicios' : 'Ingresos'} por día. Los valores están en la vista Tabla.`">
            <div class="axis">
                <span v-for="t in ticks" :key="t" :style="{ bottom: (t / top) * 100 + '%' }">{{ view === 'services' ? num(t) : `$${num(t)}` }}</span>
            </div>
            <div class="plot" @mouseleave="hover = null">
                <i v-for="t in ticks" :key="t" class="rule" :class="{ base: t === 0 }" :style="{ bottom: (t / top) * 100 + '%' }" />
                <div v-for="(p, i) in points" :key="i" class="col" :class="{ dim: active && hover !== i }" @mouseenter="hover = i" @click="hover = i">
                    <span class="fill" :style="{ height: (value(p) / top) * 100 + '%' }" />
                    <span v-if="i % every === 0" class="day">{{ p.label }}</span>
                </div>
                <div v-if="active" class="tip" :style="{ left: tipLeft + '%' }">
                    <strong>{{ view === 'services' ? servicesLabel(active.services) : money(active.total) }}</strong>
                    <span>{{ active.label }} · {{ view === 'services' ? money(active.total) : servicesLabel(active.services) }}</span>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px 20px;
    padding: 18px 20px 0;
}

.head h2 {
    margin: 0;
    padding: 0;
    font-size: 15px;
    font-weight: 600;
}

.head p {
    margin: 2px 0 0;
    color: #5d6680;
    font-size: 13px;
}

.views {
    display: flex;
    gap: 16px;
}

.views button {
    padding: 2px 0;
    border-bottom: 2px solid transparent;
    color: #5d6680;
    font-size: 13px;
    cursor: pointer;
}

.views button[aria-pressed='true'] {
    border-bottom-color: #3d93cf;
    color: #232d5c;
    font-weight: 600;
}

.chart {
    display: flex;
    gap: 10px;
    padding: 52px 20px 40px;
}

.axis {
    position: relative;
    flex-shrink: 0;
    width: 52px;
}

.axis span {
    position: absolute;
    right: 0;
    color: #5d6680;
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    line-height: 1;
    transform: translateY(50%);
}

.plot {
    position: relative;
    display: flex;
    flex: 1;
    min-width: 0;
    height: 260px;
}

.rule {
    position: absolute;
    right: 0;
    left: 0;
    border-top: 1px solid #edf1f5;
}

.rule.base {
    border-color: #b9c3cf;
}

.col {
    position: relative;
    display: flex;
    flex: 1;
    align-items: flex-end;
    justify-content: center;
    min-width: 0;
    padding: 0 1px;
}

.fill {
    width: 100%;
    max-width: 24px;
    border-radius: 4px 4px 0 0;
    background: #3d93cf;
    transition: opacity 0.12s ease;
}

.col.dim .fill {
    opacity: 0.4;
}

.day {
    position: absolute;
    top: calc(100% + 8px);
    left: 50%;
    color: #5d6680;
    font-size: 11px;
    white-space: nowrap;
    transform: translateX(-50%);
}

.tip {
    position: absolute;
    bottom: calc(100% + 6px);
    z-index: 2;
    padding: 6px 10px;
    border-radius: 4px;
    background: #232d5c;
    color: #fff;
    font-size: 12px;
    white-space: nowrap;
    pointer-events: none;
    transform: translateX(-50%);
}

.tip :is(strong, span) {
    display: block;
}

.scroll {
    max-height: 300px;
    margin-top: 12px;
    overflow: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
}

:is(th, td) {
    padding: 9px 20px;
    border-top: 1px solid #dde4ec;
    text-align: right;
}

:is(th, td):first-child {
    text-align: left;
}

th {
    position: sticky;
    top: 0;
    background: #fff;
    color: #5d6680;
    font-size: 12px;
    font-weight: 400;
}

@media (max-width: 560px) {
    .day {
        font-size: 9px;
    }
}
</style>
