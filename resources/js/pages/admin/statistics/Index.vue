<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Building2, CreditCard, Receipt } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';

import PageHeader from '@/components/admin/PageHeader.vue';
import RankList from '@/components/shared/RankList.vue';
import { applyFilters, money, num } from '@/lib/format';
import admin from '@/routes/admin';

type Option = { id: number; name: string };
type Group = { id: number; name: string; total: number }[];
type Filters = { date: string | null; month: number | null; year: number | null; payment_id: number | null; branch_id: number | null };

const props = defineProps<{
    kind: 'services' | 'expenses';
    filters: Filters;
    months: { value: number; label: string }[];
    years: number[];
    branches: Option[];
    payments: Option[];
    total: number;
    count: number;
    byBranch: Group;
    byConcept: Group;
}>();

const isServices = computed(() => props.kind === 'services');
const title = computed(() => (isServices.value ? 'Estadísticas de ingresos' : 'Estadísticas de gastos'));
const url = computed(() => (isServices.value ? admin.statistics.services() : admin.statistics.expenses()).url);

const f = reactive<Filters>({ ...props.filters });
// Ingresos y gastos comparten pantalla: al cambiar, se toman los filtros que llegan.
watch(
    () => props.filters,
    (filters) => Object.assign(f, filters),
);
const search = () => applyFilters(url.value, f);
const filtered = computed(() => Object.entries(props.filters).some(([key, value]) => value !== null && !(key === 'branch_id' && props.branches.length === 1)));

const rows = (group: Group) =>
    group.map((g) => ({ id: g.id, name: g.name, value: g.total, label: money(g.total), sub: props.total ? `${((g.total / props.total) * 100).toFixed(1)}%` : '' }));
</script>

<template>
    <Head :title="title" />

    <div class="admin-page dash">
        <PageHeader eyebrow="Indicadores" :title="title" :subtitle="branches.length === 1 ? `Sucursal ${branches[0].name}. Sin filtros se suma todo el historial.` : 'Sin filtros se suma todo el historial.'" />

        <form class="pos-filters" @submit.prevent="search">
            <label>Día<input v-model="f.date" type="date" class="admin-form-input" /></label>
            <label>
                Mes
                <select v-model="f.month" class="admin-form-input">
                    <option :value="null">Todos</option>
                    <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
                </select>
            </label>
            <label>
                Año
                <select v-model="f.year" class="admin-form-input">
                    <option :value="null">Todos</option>
                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                </select>
            </label>
            <label v-if="isServices">
                Forma de pago
                <select v-model="f.payment_id" class="admin-form-input">
                    <option :value="null">Todas</option>
                    <option v-for="p in payments" :key="p.id" :value="p.id">{{ p.name }}</option>
                </select>
            </label>
            <label v-if="branches.length > 1">
                Sucursal
                <select v-model="f.branch_id" class="admin-form-input">
                    <option :value="null">Todas</option>
                    <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
            </label>
            <button type="submit" class="admin-btn admin-btn-primary">Filtrar</button>
            <Link v-if="filtered" :href="url" class="admin-btn admin-btn-secondary">Limpiar</Link>
        </form>

        <div class="kpi-grid">
            <div class="kpi" :class="isServices ? 'accent-green' : 'accent-red'">
                <div class="kpi-label">{{ isServices ? 'Ingresos' : 'Gastos' }}</div>
                <div class="kpi-value">{{ money(total) }}</div>
            </div>
            <div class="kpi accent-blue">
                <div class="kpi-label">{{ isServices ? 'Servicios' : 'Registros' }}</div>
                <div class="kpi-value">{{ num(count) }}</div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Promedio</div>
                <div class="kpi-value">{{ money(count ? total / count : 0) }}</div>
            </div>
        </div>

        <div class="cards-grid">
            <div v-if="branches.length > 1" class="panel dash-card">
                <div class="panel-header"><h2 class="panel-title">Por sucursal</h2></div>
                <RankList :rows="rows(byBranch)" :icon="Building2" empty="Sin datos con estos filtros" :limit="12" />
            </div>
            <div class="panel dash-card">
                <div class="panel-header">
                    <h2 class="panel-title">{{ isServices ? 'Por forma de pago' : 'Por tipo de gasto' }}</h2>
                </div>
                <RankList :rows="rows(byConcept)" :icon="isServices ? CreditCard : Receipt" empty="Sin datos con estos filtros" :limit="12" />
            </div>
        </div>
    </div>
</template>
