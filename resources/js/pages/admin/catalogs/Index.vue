<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FileText, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { useCan } from '@/composables/useCan';
import { confirmDelete } from '@/lib/confirm';
import { applyFilters, num } from '@/lib/format';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';

const props = defineProps<{
    catalog: string;
    title: string;
    singular: string;
    newLabel: string;
    counted: string;
    items: Paginated<{ id: number; name: string; ending?: boolean; uses_count: number }>;
    filters: { search: string };
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Panel', href: admin.dashboard() }] } });

const can = useCan();
const base = computed(() => `/admin/${props.catalog}`);
const allowed = (ability: string) => can(`${props.catalog}.${ability}`);
const isBranches = computed(() => props.catalog === 'branches');

// La misma pantalla sirve a todos los catálogos: al cambiar de uno a otro se limpia el buscador.
const search = ref(props.filters.search);
watch(
    () => props.filters.search,
    (value) => (search.value = value),
);

const columns = computed(() => [
    { key: 'name', label: 'Nombre' },
    ...(isBranches.value ? [{ key: 'ending', label: 'Cierre automático' }] : []),
    { key: 'uses_count', label: props.counted.charAt(0).toUpperCase() + props.counted.slice(1) },
]);
const actions = computed(() => [
    ...(isBranches.value && can('registrations.view')
        ? [{ key: 'race', label: 'Carrera', icon: FileText, external: true, href: (row: any) => admin.reports.registrations(row.id).url }]
        : []),
    ...(props.catalog === 'type-expenses' && can('expenses.view')
        ? [{ key: 'pdf', label: 'PDF', icon: FileText, external: true, href: (row: any) => admin.reports.typeExpense(row.id).url }]
        : []),
    ...(allowed('edit') ? [{ key: 'edit', label: 'Editar', icon: Pencil, class: 'action-btn-edit', href: (row: any) => `${base.value}/${row.id}/edit` }] : []),
    ...(allowed('delete')
        ? [
              {
                  key: 'delete',
                  label: 'Eliminar',
                  icon: Trash2,
                  class: 'action-btn-delete',
                  onClick: (row: any) =>
                      confirmDelete(`${base.value}/${row.id}`, `¿Eliminar "${row.name}"?`, `Solo se puede eliminar si no tiene ${props.counted} ni otros registros.`),
              },
          ]
        : []),
]);
</script>

<template>
    <Head :title="title" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Catálogos"
            :title="title"
            :subtitle="`Administra el catálogo de ${title.toLowerCase()}.`"
            :actions="allowed('create') ? [{ label: newLabel, href: `${base}/create`, icon: Plus }] : []"
        />

        <DataTable
            v-model:search="search"
            :columns="columns"
            :pagination="items as any"
            :actions="actions"
            :search-icon="Search"
            search-placeholder="Buscar por nombre…"
            @search="applyFilters(base, { search })"
        >
            <template #cell-name="{ row }"><strong>{{ row.name }}</strong></template>
            <template #cell-ending="{ row }"><span class="badge" :class="row.ending ? 'badge-green' : ''">{{ row.ending ? 'Activo' : 'No' }}</span></template>
            <template #cell-uses_count="{ row }">{{ num(row.uses_count) }}</template>
        </DataTable>
    </div>
</template>
