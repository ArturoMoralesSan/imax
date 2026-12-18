<script setup lang="ts">
import { Head, Link, usePage, usePoll } from '@inertiajs/vue3';
import { ArrowRight, FilePlus, FileText, Wallet } from 'lucide-vue-next';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';

import BreakdownList from '@/components/dashboard/BreakdownList.vue';
import DayBars from '@/components/dashboard/DayBars.vue';
import PaymentBars from '@/components/dashboard/PaymentBars.vue';
import { useCan } from '@/composables/useCan';
import { applyFilters, cleanQuery, dateOnly, fixRange, isoDate, money, num } from '@/lib/format';
import admin from '@/routes/admin';

type DoctorRow = { id: number; name: string; services: number };

const props = defineProps<{
    filters: { from: string; to: string; branch_id: number | null };
    hasBranch: boolean;
    canAllBranches: boolean;
    branches: { id: number; name: string }[];
    totals: { services: number; income: number; expenses: number; net: number };
    today: { services: number; income: number; expenses: number; net: number } | null;
    chart: { label: string; services: number; total: number }[];
    byPayment: { name: string; code: string; count: number; total: number }[];
    studies: { id: number; name: string; count: number }[];
    perBranch: { id: number; name: string; services: number; income: number; expenses: number }[];
    expensesByType: { id: number; name: string; total: number }[];
    topDoctors: DoctorRow[];
    topDoctorsByBranch: { id: number; name: string; doctors: DoctorRow[] }[];
    inactiveDoctors: { id: number; name: string; last_service: string }[];
    pendingDeletions: number;
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Panel', href: admin.dashboard() }] } });

const can = useCan();

/* ---------- Filtros ---------- */

const f = reactive({ ...props.filters });
const loading = ref(false);
const search = () =>
    applyFilters(admin.dashboard().url, f, {
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });

// Mientras se escribe una fecha no válida no se busca; al salir del campo se corrige.
const onFrom = () => {
    if (f.from && f.from <= isoDate()) {
        fixRange(f);
        search();
    }
};
const onTo = () => {
    if (f.to && f.to >= f.from) {
        search();
    }
};
const onRangeBlur = () => {
    f.from ||= props.filters.from;
    f.to ||= props.filters.to;
    fixRange(f);

    if (f.from !== props.filters.from || f.to !== props.filters.to) {
        search();
    }
};

type Range = 'today' | 'week' | 'month';
const rangeStart = (range: Range) => {
    const start = new Date();

    if (range === 'week') {
        start.setDate(start.getDate() - ((start.getDay() + 6) % 7));
    } else if (range === 'month') {
        start.setDate(1);
    }

    return isoDate(start);
};
// En lunes "Hoy" y "Semana" son las mismas fechas (igual "Mes" el día 1): se señala el botón elegido.
const chosenRange = ref<Range | null>(null);
const setRange = (range: Range) => {
    chosenRange.value = range;
    f.from = rangeStart(range);
    f.to = isoDate();
    search();
};
const activeRange = computed(() => {
    if (props.filters.to !== isoDate()) {
        return null;
    }

    const matches = (['today', 'week', 'month'] as const).filter((r) => rangeStart(r) === props.filters.from);

    return matches.find((r) => r === chosenRange.value) ?? matches[0] ?? null;
});

/* ---------- Encabezado ---------- */

const page = usePage<{ auth: { branch: { id: number; name: string } | null } }>();
// El encargado de sucursal ve un panel sencillo, solo con lo suyo.
const ownBranch = computed(() => (props.canAllBranches ? null : page.props.auth.branch));
const pickBranch = computed(() => props.canAllBranches && props.branches.length > 1);
const isToday = computed(() => props.filters.from === isoDate() && props.filters.to === isoDate());
const period = computed(() =>
    props.filters.from === props.filters.to ? dateOnly(props.filters.from) : `${dateOnly(props.filters.from)} al ${dateOnly(props.filters.to)}`,
);
const when = computed(() => (isToday.value ? 'hoy' : 'en el periodo'));

/* ---------- En vivo: hoy se actualiza solo cada minuto ---------- */

const updatedAt = ref(new Date());
const live = usePoll(
    60_000,
    {
        only: ['totals', 'today', 'chart', 'byPayment', 'studies', 'perBranch', 'expensesByType', 'topDoctors', 'topDoctorsByBranch', 'pendingDeletions'],
        onSuccess: () => (updatedAt.value = new Date()),
    },
    { autoStart: false },
);
watch(isToday, (today) => (today ? live.start() : live.stop()), { immediate: true });
watch(
    () => props.filters,
    () => (updatedAt.value = new Date()),
);
onBeforeUnmount(() => live.stop());
const updatedLabel = computed(() => updatedAt.value.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' }));

/* ---------- Listas y reportes ---------- */

const range = computed(() => ({ from: props.filters.from, to: props.filters.to }));
const paidTotal = computed(() => props.byPayment.reduce((sum, p) => sum + p.total, 0));
const paymentRows = computed(() =>
    props.byPayment.map((p) => ({
        id: p.code,
        name: p.name,
        value: p.total,
        label: money(p.total),
        sub: `${num(p.count)} ${p.count === 1 ? 'pago' : 'pagos'} · ${(paidTotal.value > 0 ? (p.total / paidTotal.value) * 100 : 0).toFixed(0)}%`,
    })),
);
const studyRows = computed(() => props.studies.map((s) => ({ id: s.id, name: s.name, value: s.count, label: num(s.count) })));
const expenseRows = computed(() =>
    props.expensesByType.map((e) => ({
        id: e.id,
        name: e.name,
        value: e.total,
        label: money(e.total),
        pdf: admin.reports.typeExpense(e.id, { query: cleanQuery(props.filters) }).url,
    })),
);

const allTop = ref(false);
const allInactive = ref(false);
// 0 = todas las sucursales juntas
const doctorTab = ref(0);
const topList = computed(() => (doctorTab.value ? (props.topDoctorsByBranch.find((b) => b.id === doctorTab.value)?.doctors ?? []) : props.topDoctors));
const topRows = computed(() =>
    topList.value.map((d) => ({
        id: d.id,
        name: d.name,
        services: num(d.services),
        pdf: admin.reports.doctorPeriod(d.id, { query: cleanQuery({ ...range.value, branch_id: doctorTab.value || props.filters.branch_id }) }).url,
    })),
);
watch(
    () => props.topDoctorsByBranch,
    (list) => {
        if (!list.some((b) => b.id === doctorTab.value)) {
            doctorTab.value = 0;
        }
    },
);

const branchTotal = computed(() =>
    props.perBranch.reduce((t, b) => ({ services: t.services + b.services, income: t.income + b.income, expenses: t.expenses + b.expenses }), {
        services: 0,
        income: 0,
        expenses: 0,
    }),
);
const maxIncome = computed(() => Math.max(...props.perBranch.map((b) => b.income), 0));
</script>

<template>
    <Head title="Panel" />

    <div class="admin-page board" :class="{ 'is-loading': loading }">
        <header class="board-head">
            <div class="board-scope">
                <h1 :class="{ 'sr-only': pickBranch }">{{ ownBranch?.name ?? 'Panel' }}</h1>
                <select v-if="pickBranch" v-model="f.branch_id" class="scope-select" aria-label="Sucursal" @change="search">
                    <option :value="null">Todas las sucursales</option>
                    <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
                <p>{{ period }}<template v-if="isToday"> · actualizado a las {{ updatedLabel }}</template></p>
            </div>
            <div class="board-actions">
                <Link v-if="can('expenses.create')" :href="admin.expenses.create().url" class="admin-btn admin-btn-secondary"><Wallet :size="14" /> Registrar gasto</Link>
                <Link v-if="can('services.create')" :href="admin.services.create().url" class="admin-btn admin-btn-primary"><FilePlus :size="14" /> Nuevo servicio</Link>
            </div>
        </header>

        <div v-if="!hasBranch" class="alert alert-warn">Tu usuario no tiene sucursal asignada. Pide al administrador que te asigne una.</div>

        <!-- La cuenta del periodo: ingresos - gastos = balance -->
        <section class="sheet account">
            <form class="account-period" @submit.prevent="search">
                <div class="tabs">
                    <button type="button" :aria-pressed="activeRange === 'today'" @click="setRange('today')">Hoy</button>
                    <button type="button" :aria-pressed="activeRange === 'week'" @click="setRange('week')">Semana</button>
                    <button type="button" :aria-pressed="activeRange === 'month'" @click="setRange('month')">Mes</button>
                </div>
                <div class="account-dates">
                    <label>Del <input v-model="f.from" type="date" :max="isoDate()" @change="onFrom" @blur="onRangeBlur" /></label>
                    <label>al <input v-model="f.to" type="date" :min="f.from" @change="onTo" @blur="onRangeBlur" /></label>
                </div>
            </form>

            <div class="account-sum">
                <div><span>Ingresos</span><b>{{ money(totals.income) }}</b></div>
                <i aria-hidden="true">−</i>
                <div><span>Gastos</span><b>{{ money(totals.expenses) }}</b></div>
                <i aria-hidden="true">=</i>
                <div class="result" :class="{ negative: totals.net < 0 }"><span>Balance</span><b>{{ money(totals.net) }}</b></div>
                <div class="count"><span>Servicios</span><b>{{ num(totals.services) }}</b></div>
            </div>

            <!-- Con otro periodo elegido, lo de hoy sigue a la vista -->
            <div v-if="today && !isToday" class="account-today">
                <strong>Hoy</strong>
                <span>Ingresos <b>{{ money(today.income) }}</b></span>
                <span>Gastos <b>{{ money(today.expenses) }}</b></span>
                <span>Servicios <b>{{ num(today.services) }}</b></span>
            </div>

            <Link v-if="pendingDeletions" :href="admin.deleteRequests.index({ query: { status: 'pendiente' } }).url" class="account-pending">
                <span><strong>{{ pendingDeletions }}</strong> {{ pendingDeletions === 1 ? 'solicitud de eliminación espera' : 'solicitudes de eliminación esperan' }} tu autorización</span>
                <span class="go">Revisar <ArrowRight :size="14" /></span>
            </Link>
        </section>

        <!-- Encargado: formas de pago y sus reportes -->
        <div v-if="!canAllBranches" class="board-own">
            <section class="sheet">
                <h2>Formas de pago</h2>
                <BreakdownList :rows="paymentRows" :total="paidTotal" :empty="`Sin pagos ${when}`" />
            </section>
            <section v-if="ownBranch" class="sheet">
                <h2>Reportes en PDF</h2>
                <a :href="admin.reports.branch(ownBranch.id, { query: range }).url" target="_blank" class="report-link">
                    <FileText :size="16" /><span>Ingresos y gastos</span><ArrowRight :size="14" />
                </a>
                <a v-if="can('expenses.view')" :href="admin.reports.branchExpenses(ownBranch.id, { query: range }).url" target="_blank" class="report-link">
                    <FileText :size="16" /><span>Solo gastos</span><ArrowRight :size="14" />
                </a>
            </section>
        </div>

        <!-- Administrador -->
        <div v-else class="board-body">
            <DayBars class="sheet" :points="chart" :last-days="filters.from === filters.to" />

            <div class="board-row pay-row">
                <section class="sheet">
                    <h2>Métodos de pago</h2>
                    <PaymentBars :rows="byPayment" :empty="`Sin pagos ${when}`" />
                </section>

                <section class="sheet">
                    <h2>Ingresos y gastos por sucursal</h2>
                    <div class="scroll">
                        <table class="grid-table branches">
                            <thead>
                                <tr><th>Sucursal</th><th class="num">Servicios</th><th class="num">Ingresos</th><th class="num">Gastos</th><th class="num">Balance</th><th>PDF</th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="b in perBranch" :key="b.id">
                                    <th scope="row">
                                        {{ b.name }}
                                        <span class="meter"><i :style="{ width: (maxIncome ? (b.income / maxIncome) * 100 : 0) + '%' }" /></span>
                                    </th>
                                    <td class="num">{{ num(b.services) }}</td>
                                    <td class="num strong">{{ money(b.income) }}</td>
                                    <td class="num">{{ money(b.expenses) }}</td>
                                    <td class="num" :class="{ negative: b.income < b.expenses }">{{ money(b.income - b.expenses) }}</td>
                                    <td class="pdfs">
                                        <a :href="admin.reports.branch(b.id, { query: range }).url" target="_blank" :aria-label="`PDF de ingresos de ${b.name}`">Ingresos</a>
                                        <a v-if="can('expenses.view')" :href="admin.reports.branchExpenses(b.id, { query: range }).url" target="_blank" :aria-label="`PDF de gastos de ${b.name}`">Gastos</a>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot v-if="perBranch.length > 1">
                                <tr>
                                    <th scope="row">Total</th>
                                    <td class="num">{{ num(branchTotal.services) }}</td>
                                    <td class="num">{{ money(branchTotal.income) }}</td>
                                    <td class="num">{{ money(branchTotal.expenses) }}</td>
                                    <td class="num">{{ money(branchTotal.income - branchTotal.expenses) }}</td>
                                    <td />
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            <div class="board-row">
                <section class="sheet">
                    <h2>Estudios más populares</h2>
                    <BreakdownList :rows="studyRows" :limit="8" :empty="`Sin estudios ${when}`" />
                </section>
                <section class="sheet">
                    <h2>Gastos más populares</h2>
                    <BreakdownList :rows="expenseRows" :limit="8" :empty="`Sin gastos ${when}`" />
                </section>
            </div>

            <div class="board-row">
                <section class="sheet">
                    <div class="sheet-head">
                        <h2>Top doctores</h2>
                        <select v-if="topDoctorsByBranch.length > 1" v-model="doctorTab" class="small-select" aria-label="Sucursal de los doctores">
                            <option :value="0">Todas las sucursales</option>
                            <option v-for="b in topDoctorsByBranch" :key="b.id" :value="b.id">{{ b.name }}</option>
                        </select>
                    </div>
                    <table v-if="topRows.length" class="grid-table">
                        <thead>
                            <tr><th>Doctor</th><th class="num">Servicios</th><th>PDF</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="d in topRows.slice(0, allTop ? undefined : 10)" :key="d.id">
                                <th scope="row">{{ d.name }}</th>
                                <td class="num">{{ d.services }}</td>
                                <td class="pdfs"><a :href="d.pdf" target="_blank" :aria-label="`PDF de ${d.name}`">Reporte</a></td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="none">Ningún doctor ha enviado pacientes {{ when }}.</p>
                    <button v-if="topRows.length > 10" type="button" class="more" @click="allTop = !allTop">{{ allTop ? 'Ver menos' : `Ver los ${topRows.length}` }}</button>
                </section>

                <section class="sheet">
                    <div class="sheet-head"><h2>Doctores con menor frecuencia de servicios</h2></div>
                    <table class="grid-table">
                        <thead>
                            <tr><th>Doctor</th><th class="num">Último servicio</th><th>PDF</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="d in inactiveDoctors.slice(0, allInactive ? undefined : 10)" :key="d.id">
                                <th scope="row">{{ d.name }}</th>
                                <td class="num">{{ d.last_service }}</td>
                                <td class="pdfs"><a :href="admin.reports.doctor(d.id).url" target="_blank" :aria-label="`PDF de ${d.name}`">Reporte</a></td>
                            </tr>
                        </tbody>
                    </table>
                    <button v-if="inactiveDoctors.length > 10" type="button" class="more" @click="allInactive = !allInactive">
                        {{ allInactive ? 'Ver menos' : `Ver los ${inactiveDoctors.length}` }}
                    </button>
                </section>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Colores del logotipo: azul claro para datos, marino para texto. Hojas planas con líneas finas. */
.board {
    --navy: #232d5c;
    --sky: #3d93cf;
    --link: #1f6fa8;
    --soft: #5d6680;
    --line: #dde4ec;
    --wash: #eaf3fa;

    color: var(--navy);
    transition: opacity 0.2s ease;
}

.board.is-loading {
    opacity: 0.55;
    pointer-events: none;
}

.board :is(button, a, select, input):focus-visible {
    outline: 2px solid var(--sky);
    outline-offset: 2px;
}

.board-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
}

.board-scope {
    min-width: 0;
}

.board-scope h1:not(.sr-only),
.scope-select {
    max-width: 100%;
    margin: 0;
    font-size: 28px;
    font-weight: 400;
    line-height: 1.3;
    letter-spacing: -0.02em;
}

.scope-select {
    margin-left: -4px;
    padding-right: 10px;
    border: 0;
    background: transparent;
    color: inherit;
    cursor: pointer;
    field-sizing: content;
}

.scope-select option {
    font-size: 14px;
}

.board-scope p {
    margin: 4px 0 0;
    color: var(--soft);
    font-size: 13px;
}

.board-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.sheet {
    border: 1px solid var(--line);
    border-radius: 4px;
    background: #fff;
}

.board h2 {
    margin: 0;
    padding: 18px 20px 10px;
    font-size: 15px;
    font-weight: 600;
}

/* ---------- Cuenta del periodo ---------- */

.account {
    margin-bottom: 20px;
    border-top: 3px solid var(--sky);
}

.account-period {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 4px 20px;
    padding: 0 20px;
    border-bottom: 1px solid var(--line);
}

.tabs {
    display: flex;
    gap: 20px;
}

.tabs button {
    margin-bottom: -1px;
    padding: 13px 0 11px;
    border-bottom: 2px solid transparent;
    color: var(--soft);
    font-size: 13px;
    cursor: pointer;
}

.tabs button:hover {
    color: var(--navy);
}

.tabs button[aria-pressed='true'] {
    border-bottom-color: var(--sky);
    color: var(--navy);
    font-weight: 600;
}

.account-dates {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 12px;
    padding: 8px 0;
    color: var(--soft);
    font-size: 13px;
}

.account-dates input {
    border: 0;
    background: transparent;
    color: var(--navy);
    font-size: 13px;
}

.account-sum {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 16px 24px;
    padding: 26px 20px 28px;
}

.account-sum span {
    display: block;
    margin-bottom: 4px;
    color: var(--soft);
    font-size: 13px;
}

.account-sum :is(b, i) {
    font-size: clamp(22px, 2.3vw, 32px);
    font-style: normal;
    font-weight: 400;
    line-height: 1.15;
    letter-spacing: -0.02em;
    white-space: nowrap;
}

.account-sum i {
    color: var(--sky);
}

.account-sum .result b {
    font-weight: 700;
}

.account-sum .count {
    margin-left: auto;
    padding-left: 28px;
    border-left: 1px solid var(--line);
}

.grid-table .negative,
.account-sum .negative b {
    color: #b3261e;
}

.account-today {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 24px;
    padding: 11px 20px;
    border-top: 1px solid var(--line);
    color: var(--soft);
    font-size: 13px;
}

.account-today :is(strong, b) {
    color: var(--navy);
    font-weight: 600;
}

.account-pending {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 4px 16px;
    padding: 11px 20px;
    border-top: 1px solid #f0dfbd;
    background: #fdf7ea;
    color: #6b4700;
    font-size: 13px;
}

.account-pending .go {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
}

.account-pending:hover .go {
    text-decoration: underline;
}

/* ---------- Cuerpo ---------- */

.board-own {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    align-items: start;
    gap: 20px;
}

.board-body {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 20px;
}

.board-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: start;
    gap: 20px;
}

.board-row.pay-row {
    grid-template-columns: minmax(0, 2fr) minmax(0, 4fr);
    align-items: stretch;
}

.sheet-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0 24px;
    padding-right: 20px;
    border-bottom: 1px solid var(--line);
}

.sheet-head h2 {
    padding: 12px 0 12px 20px;
}

.small-select {
    margin-left: auto;
    border: 0;
    background: transparent;
    color: var(--soft);
    font-size: 13px;
    cursor: pointer;
}

.scroll {
    overflow-x: auto;
}

.grid-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.grid-table :is(th, td) {
    padding: 11px 10px;
    border-top: 1px solid var(--line);
    text-align: left;
    white-space: nowrap;
}

.grid-table :is(th, td):first-child {
    padding-left: 20px;
}

.grid-table :is(th, td):last-child {
    padding-right: 20px;
}

.grid-table thead th {
    border-top: 0;
    color: var(--soft);
    font-size: 12px;
    font-weight: 400;
}

.grid-table tbody th {
    font-weight: 500;
    white-space: normal;
}

.grid-table tbody tr:hover {
    background: #f6fafd;
}

.grid-table tfoot :is(th, td) {
    border-top: 1px solid var(--navy);
    font-weight: 600;
}

.grid-table .num {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

.grid-table .strong {
    font-weight: 600;
}

.branches tbody th {
    width: 30%;
    min-width: 140px;
}

.meter {
    display: block;
    height: 4px;
    margin-top: 7px;
    background: var(--wash);
}

.meter i {
    display: block;
    height: 100%;
    border-radius: 0 2px 2px 0;
    background: var(--sky);
}

.pdfs {
    width: 1%;
}

.pdfs a {
    color: var(--link);
}

.pdfs a + a {
    margin-left: 12px;
}

.pdfs a:hover {
    text-decoration: underline;
}

.none {
    margin: 0;
    padding: 16px 20px 20px;
    color: var(--soft);
    font-size: 13px;
}

.more {
    width: 100%;
    padding: 12px;
    border-top: 1px solid var(--line);
    color: var(--link);
    font-size: 13px;
    cursor: pointer;
}

.more:hover,
.report-link:hover {
    background: var(--wash);
}

.report-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 20px;
    border-top: 1px solid var(--line);
    font-size: 14px;
}

.report-link svg {
    flex-shrink: 0;
    color: var(--sky);
}

.report-link span {
    flex: 1;
}

@media (max-width: 1180px) {
    .board-row.pay-row {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 760px) {
    .board-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        width: 100%;
    }

    .board-actions .admin-btn {
        width: 100%;
        justify-content: center;
    }

    .board-row,
    .board-own {
        grid-template-columns: minmax(0, 1fr);
    }

    .account-sum {
        display: grid;
        gap: 12px;
    }

    .account-sum > div {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
    }

    .account-sum span {
        margin: 0;
    }

    .account-sum i {
        display: none;
    }

    .account-sum .result {
        padding-top: 12px;
        border-top: 1px solid var(--navy);
    }

    .account-sum .count {
        margin: 0;
        padding: 12px 0 0;
        border-top: 1px solid var(--line);
        border-left: 0;
    }
}
</style>
