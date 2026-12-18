<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Calculator, FileText } from 'lucide-vue-next';
import { reactive } from 'vue';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import Pager from '@/components/shared/Pager.vue';
import { applyFilters, cleanQuery, completeRange, money, shortDate } from '@/lib/format';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';

type Closure = {
    id: number;
    date: string;
    branch: string;
    cash_total: number;
    card_total: number;
    transfer_total: number;
    expenses: number;
    total: number;
    total_delivery: number;
    closed_at: string | null;
};

const props = defineProps<{
    closures: Paginated<Closure>;
    filters: { branch_id: number | null; from: string | null; to: string | null };
    branches: { id: number; name: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            { title: 'Cierres diarios', href: admin.closures.index() },
        ],
    },
});

const f = reactive({ ...props.filters });
const search = () => applyFilters(admin.closures.index().url, completeRange(f));
const pdf = (date: string) => admin.reports.closures(date, { query: cleanQuery({ branch_id: props.filters.branch_id }) }).url;
</script>

<template>
    <Head title="Cierres diarios" />

    <div class="admin-page">
        <PageHeader eyebrow="Indicadores" title="Cierres diarios" subtitle="Cortes generados automáticamente al final del día." />

        <form class="pos-filters" @submit.prevent="search">
            <label>Desde<input v-model="f.from" type="date" class="admin-form-input" /></label>
            <label>Hasta<input v-model="f.to" type="date" :min="f.from ?? undefined" class="admin-form-input" /></label>
            <label v-if="branches.length > 1">
                Sucursal
                <select v-model="f.branch_id" class="admin-form-input">
                    <option :value="null">Todas</option>
                    <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
            </label>
            <button type="submit" class="admin-btn admin-btn-primary">Filtrar</button>
        </form>

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Sucursal</th>
                            <th class="num">Efectivo</th>
                            <th class="num">Tarjeta</th>
                            <th class="num">Transferencia</th>
                            <th class="num">Gastos</th>
                            <th class="num">Total</th>
                            <th class="num">A entregar</th>
                            <th class="num"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in closures.data" :key="c.id">
                            <td>{{ shortDate(c.date) }}<div class="muted">{{ c.closed_at }}</div></td>
                            <td><strong>{{ c.branch }}</strong></td>
                            <td class="num">{{ money(c.cash_total) }}</td>
                            <td class="num">{{ money(c.card_total) }}</td>
                            <td class="num">{{ money(c.transfer_total) }}</td>
                            <td class="num">{{ money(c.expenses) }}</td>
                            <td class="num"><strong>{{ money(c.total) }}</strong></td>
                            <td class="num"><strong>{{ money(c.total_delivery) }}</strong></td>
                            <td class="num"><a :href="pdf(c.date)" target="_blank" class="admin-btn admin-btn-secondary btn-sm" title="Corte general de ese día"><FileText :size="13" /> PDF</a></td>
                        </tr>
                        <tr v-if="!closures.data.length">
                            <td colspan="9" class="tbl-empty-cell"><EmptyState :icon="Calculator" text="No hay cierres" sub="Se generan solos al terminar el día." /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="closures.links" :total="closures.total" :from="closures.from" :to="closures.to" />
        </div>
    </div>
</template>
