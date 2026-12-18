<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpDown, FileText, Pencil, Plus, Stethoscope, Trash2 } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import Pager from '@/components/shared/Pager.vue';
import { useCan } from '@/composables/useCan';
import { confirmDelete } from '@/lib/confirm';
import { applyFilters, cleanQuery, completeRange } from '@/lib/format';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';

type Doctor = {
    id: number;
    name: string;
    last_name: string;
    address: string | null;
    cp: string | null;
    email: string | null;
    tel: string | null;
    count_services: number;
    last_service: string;
    branch: string;
    can_delete: boolean;
};

const props = defineProps<{
    doctors: Paginated<Doctor>;
    filters: { search: string; sort: string; dir: 'asc' | 'desc'; from: string | null; to: string | null };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            { title: 'Doctores', href: admin.doctors.index() },
        ],
    },
});

const can = useCan();
const f = reactive({ ...props.filters });
const search = () => applyFilters(admin.doctors.index().url, completeRange(f));

const columns = [
    { key: 'last_name', label: 'Apellidos' },
    { key: 'name', label: 'Nombre' },
    { key: 'address', label: 'Dirección' },
    { key: 'cp', label: 'C.P.' },
    { key: 'email', label: 'Correo' },
    { key: 'tel', label: 'Teléfono' },
    { key: 'count_services', label: 'Servicios' },
    { key: 'last_service_date', label: 'Último envío' },
];
const sortBy = (key: string) => {
    f.dir = f.sort === key && f.dir === 'asc' ? 'desc' : 'asc';
    f.sort = key;
    search();
};
const sortIcon = (key: string) => (props.filters.sort !== key ? ArrowUpDown : props.filters.dir === 'asc' ? ArrowUp : ArrowDown);

const exportUrl = computed(() => admin.reports.doctors({ query: cleanQuery(props.filters) }).url);
const doctorPdf = (id: number) => admin.reports.doctor(id, { query: cleanQuery({ from: props.filters.from, to: props.filters.to }) }).url;
const remove = (d: Doctor) =>
    confirmDelete(admin.doctors.destroy(d.id).url, `¿Eliminar a ${d.name} ${d.last_name}?`, 'Sus servicios se conservan, pero quedarán sin doctor.');
</script>

<template>
    <Head title="Doctores" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Servicios"
            title="Doctores"
            subtitle="Doctores que envían pacientes y su actividad."
            :actions="can('doctors.create') ? [{ label: 'Nuevo doctor', href: admin.doctors.create().url, icon: Plus }] : []"
        />

        <form class="pos-filters" @submit.prevent="search">
            <label>Nombre<input v-model="f.search" type="search" class="admin-form-input" placeholder="Nombre o apellido…" /></label>
            <label>Servicios desde<input v-model="f.from" type="date" class="admin-form-input" /></label>
            <label>Hasta<input v-model="f.to" type="date" :min="f.from ?? undefined" class="admin-form-input" /></label>
            <button type="submit" class="admin-btn admin-btn-primary">Filtrar</button>
            <Link v-if="filters.search || filters.from" :href="admin.doctors.index().url" class="admin-btn admin-btn-secondary">Limpiar</Link>
            <a :href="exportUrl" target="_blank" class="admin-btn admin-btn-secondary"><FileText :size="14" /> Exportar PDF</a>
        </form>

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th v-for="c in columns" :key="c.key" :aria-sort="filters.sort === c.key ? (filters.dir === 'asc' ? 'ascending' : 'descending') : 'none'">
                                <button type="button" class="sort" :class="{ on: filters.sort === c.key }" @click="sortBy(c.key)">
                                    {{ c.label }} <component :is="sortIcon(c.key)" :size="12" />
                                </button>
                            </th>
                            <th>Alta en</th>
                            <th class="num">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in doctors.data" :key="d.id">
                            <td><strong>{{ d.last_name }}</strong></td>
                            <td>{{ d.name }}</td>
                            <td style="max-width: 200px">{{ d.address || '—' }}</td>
                            <td>{{ d.cp || '—' }}</td>
                            <td>{{ d.email || '—' }}</td>
                            <td>{{ d.tel || '—' }}</td>
                            <td><span class="badge" :class="d.count_services ? 'badge-green' : ''">{{ d.count_services }}</span></td>
                            <td :class="{ muted: !d.count_services }">{{ d.last_service }}</td>
                            <td class="muted">{{ d.branch }}</td>
                            <td>
                                <div class="row-actions">
                                    <a :href="doctorPdf(d.id)" target="_blank" class="action-btn" title="Reporte del doctor"><FileText :size="14" /></a>
                                    <Link v-if="can('doctors.edit')" :href="admin.doctors.edit(d.id).url" class="action-btn action-btn-edit" title="Editar"><Pencil :size="14" /></Link>
                                    <button v-if="can('doctors.delete') && d.can_delete" type="button" class="action-btn action-btn-delete" title="Eliminar" @click="remove(d)"><Trash2 :size="14" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!doctors.data.length">
                            <td colspan="10" class="tbl-empty-cell"><EmptyState :icon="Stethoscope" text="No se encontraron doctores" sub="Prueba con otro nombre o fechas." /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="doctors.links" :total="doctors.total" :from="doctors.from" :to="doctors.to" />
        </div>
    </div>
</template>

<style scoped>
.sort {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: inherit;
    font: inherit;
    letter-spacing: inherit;
    text-transform: inherit;
    white-space: nowrap;
}

.sort svg {
    opacity: 0.4;
}

.sort.on {
    color: #2176b5;
}

.sort.on svg {
    opacity: 1;
}
</style>
