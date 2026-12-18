<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FileText, Pencil, Plus, Trash2, Wallet } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import Pager from '@/components/shared/Pager.vue';
import { useCan } from '@/composables/useCan';
import { confirmDelete, requestDeletion } from '@/lib/confirm';
import { applyFilters, cleanQuery, completeRange, money, shortDate } from '@/lib/format';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';

type Expense = { id: number; date: string; branch: string; type: string; person_name: string; amount: number | string; delete_requested: boolean };

const props = defineProps<{
    total: number;
    expenses: Paginated<Expense>;
    filters: { branch_id: number | null; type_expense_id: number | null; from: string | null; to: string | null };
    types: { id: number; name: string }[];
    branches: { id: number; name: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            { title: 'Gastos', href: admin.expenses.index() },
        ],
    },
});

const can = useCan();
const f = reactive({ ...props.filters });
const search = () => applyFilters(admin.expenses.index().url, completeRange(f));

/* Reportes con los filtros aplicados. */
const range = computed(() => ({ from: props.filters.from, to: props.filters.to }));
const branchPdf = computed(() => {
    const branch = props.filters.branch_id ?? (props.branches.length === 1 ? props.branches[0].id : null);

    return branch ? admin.reports.branchExpenses(branch, { query: cleanQuery(range.value) }).url : null;
});
const typePdf = computed(() =>
    props.filters.type_expense_id
        ? admin.reports.typeExpense(props.filters.type_expense_id, { query: cleanQuery({ ...range.value, branch_id: props.filters.branch_id }) }).url
        : null,
);

const remove = (e: Expense) =>
    confirmDelete(admin.expenses.destroy(e.id).url, `¿Eliminar el gasto de ${e.person_name}?`, `${e.type} por ${money(e.amount)}. Se borrará definitivamente.`);
const ask = (e: Expense) => requestDeletion(admin.expenses.deleteRequest(e.id).url, `Solicitar eliminar el gasto de ${e.person_name}`);
</script>

<template>
    <Head title="Gastos" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Gastos"
            title="Gastos"
            subtitle="Salidas de dinero de las sucursales."
            :actions="can('expenses.create') ? [{ label: 'Nuevo gasto', href: admin.expenses.create().url, icon: Plus }] : []"
        />

        <form class="pos-filters" @submit.prevent="search">
            <label>Desde<input v-model="f.from" type="date" class="admin-form-input" /></label>
            <label>Hasta<input v-model="f.to" type="date" :min="f.from ?? undefined" class="admin-form-input" /></label>
            <label>
                Tipo de gasto
                <select v-model="f.type_expense_id" class="admin-form-input">
                    <option :value="null">Todos</option>
                    <option v-for="t in types" :key="t.id" :value="t.id">{{ t.name }}</option>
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
            <a v-if="branchPdf" :href="branchPdf" target="_blank" class="admin-btn admin-btn-secondary" title="Gastos de la sucursal en las fechas filtradas (hoy, si no hay fechas)">
                <FileText :size="14" /> PDF sucursal
            </a>
            <a v-if="typePdf" :href="typePdf" target="_blank" class="admin-btn admin-btn-secondary" title="Gastos de este tipo por sucursal (últimos 5 días, si no hay fechas)">
                <FileText :size="14" /> PDF del tipo
            </a>
        </form>

        <div class="kpi-grid">
            <div class="kpi accent-blue">
                <div class="kpi-label">Gastos</div>
                <div class="kpi-value">{{ expenses.total }}</div>
            </div>
            <div class="kpi accent-red">
                <div class="kpi-label">Total gastado</div>
                <div class="kpi-value">{{ money(total) }}</div>
            </div>
        </div>

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th v-if="branches.length > 1">Sucursal</th>
                            <th>Tipo de gasto</th>
                            <th>Nombre</th>
                            <th class="num">Monto</th>
                            <th class="num">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="e in expenses.data" :key="e.id">
                            <td>{{ shortDate(e.date) }}</td>
                            <td v-if="branches.length > 1">{{ e.branch }}</td>
                            <td><span class="badge">{{ e.type }}</span></td>
                            <td>{{ e.person_name }}</td>
                            <td class="num"><strong>{{ money(e.amount) }}</strong></td>
                            <td>
                                <div class="row-actions">
                                    <span v-if="e.delete_requested" class="badge badge-amber">Eliminación solicitada</span>
                                    <Link v-if="can('expenses.edit')" :href="admin.expenses.edit(e.id).url" class="action-btn action-btn-edit" title="Editar"><Pencil :size="14" /></Link>
                                    <button v-if="can('expenses.delete')" type="button" class="action-btn action-btn-delete" title="Eliminar" @click="remove(e)"><Trash2 :size="14" /></button>
                                    <button v-else-if="!e.delete_requested && can('delete-requests.create')" type="button" class="action-btn action-btn-delete" title="Solicitar eliminación" @click="ask(e)"><Trash2 :size="14" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!expenses.data.length">
                            <td colspan="6" class="tbl-empty-cell"><EmptyState :icon="Wallet" text="No hay gastos con estos filtros" sub="Prueba con otras fechas o tipo de gasto." /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="expenses.links" :total="expenses.total" :from="expenses.from" :to="expenses.to" />
        </div>
    </div>
</template>
