<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FileText, Pencil, Plus, ScanLine, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import Pager from '@/components/shared/Pager.vue';
import { useCan } from '@/composables/useCan';
import { confirmDelete, requestDeletion } from '@/lib/confirm';
import { applyFilters, money, shortDate } from '@/lib/format';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';
import { show as note } from '@/routes/notes';

type Service = {
    id: number;
    folio: string;
    date: string;
    hour: string;
    branch: string;
    patient: string;
    doctor: string;
    studies: string[];
    cost: number;
    print: string;
    no_rx: number | null;
    delete_requested: boolean;
};

const props = defineProps<{
    services: Paginated<Service>;
    filters: { search: string; month: number; year: number; branch_id: number | null };
    months: { value: number; label: string }[];
    years: number[];
    branches: { id: number; name: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            { title: 'Servicios', href: admin.services.index() },
        ],
    },
});

const can = useCan();
const f = reactive({ ...props.filters });
const search = () => applyFilters(admin.services.index().url, f);

const remove = (s: Service) =>
    confirmDelete(admin.services.destroy(s.id).url, `¿Eliminar el servicio de ${s.patient}?`, `Folio ${s.folio} por ${money(s.cost)}. Se borrará definitivamente.`);
const ask = (s: Service) => requestDeletion(admin.services.deleteRequest(s.id).url, `Solicitar eliminar el servicio de ${s.patient}`);
</script>

<template>
    <Head title="Servicios" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Servicios"
            title="Servicios"
            subtitle="Pacientes atendidos, estudios, cobros y notas de venta."
            :actions="can('services.create') ? [{ label: 'Nuevo servicio', href: admin.services.create().url, icon: Plus }] : []"
        />

        <form class="pos-filters" @submit.prevent="search">
            <label>Paciente<input v-model="f.search" type="search" class="admin-form-input" placeholder="Buscar por nombre…" /></label>
            <label>
                Mes
                <select v-model="f.month" class="admin-form-input">
                    <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
                </select>
            </label>
            <label>
                Año
                <select v-model="f.year" class="admin-form-input">
                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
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
        </form>

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th v-if="branches.length > 1">Sucursal</th>
                            <th>Paciente</th>
                            <th>Doctor</th>
                            <th>Estudios</th>
                            <th class="num">Costo</th>
                            <th class="center">Impresa</th>
                            <th class="num">N° RX</th>
                            <th class="num">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="s in services.data" :key="s.id">
                            <td><strong>{{ s.folio }}</strong></td>
                            <td>{{ shortDate(s.date) }}<div class="muted">{{ s.hour }}</div></td>
                            <td v-if="branches.length > 1">{{ s.branch }}</td>
                            <td>{{ s.patient }}</td>
                            <td :class="{ muted: s.doctor === 'Sin doctor' }">{{ s.doctor }}</td>
                            <td style="max-width: 240px">{{ s.studies.join(', ') }}</td>
                            <td class="num"><strong>{{ money(s.cost) }}</strong></td>
                            <td class="center"><span class="badge" :class="s.print === 'Sí' ? 'badge-green' : ''">{{ s.print || '—' }}</span></td>
                            <td class="num">{{ s.no_rx ?? '—' }}</td>
                            <td>
                                <div class="row-actions">
                                    <span v-if="s.delete_requested" class="badge badge-amber">Eliminación solicitada</span>
                                    <a :href="note(s.id).url" target="_blank" class="action-btn" title="Nota de venta"><FileText :size="14" /> Nota</a>
                                    <Link v-if="can('services.edit')" :href="admin.services.edit(s.id).url" class="action-btn action-btn-edit" title="Editar"><Pencil :size="14" /></Link>
                                    <button v-if="can('services.delete')" type="button" class="action-btn action-btn-delete" title="Eliminar" @click="remove(s)"><Trash2 :size="14" /></button>
                                    <button v-else-if="!s.delete_requested && can('delete-requests.create')" type="button" class="action-btn action-btn-delete" title="Solicitar eliminación" @click="ask(s)"><Trash2 :size="14" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!services.data.length">
                            <td colspan="10" class="tbl-empty-cell"><EmptyState :icon="ScanLine" text="No hay servicios con estos filtros" sub="Prueba con otro mes, paciente o sucursal." /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="services.links" :total="services.total" :from="services.from" :to="services.to" />
        </div>
    </div>
</template>
