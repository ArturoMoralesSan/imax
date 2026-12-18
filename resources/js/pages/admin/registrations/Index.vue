<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChartPie, FileText, Flag, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import Pager from '@/components/shared/Pager.vue';
import { useCan } from '@/composables/useCan';
import { confirmDelete } from '@/lib/confirm';
import { applyFilters, money } from '@/lib/format';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';

type Registration = {
    id: number;
    name: string;
    age: number | null;
    sex: string;
    size: string;
    cellphone: string | null;
    type: string;
    cost: number;
    race: string | null;
    branch: string | null;
    created_at: string;
};

const props = defineProps<{ registers: Paginated<Registration>; filters: { branch_id: number | null }; branches: { id: number; name: string }[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            { title: 'Participantes', href: admin.registrations.index() },
        ],
    },
});

const can = useCan();
const f = reactive({ ...props.filters });
const search = () => applyFilters(admin.registrations.index().url, f);
const pdfBranch = computed(() => props.filters.branch_id ?? (props.branches.length === 1 ? props.branches[0].id : null));
const remove = (r: Registration) => confirmDelete(admin.registrations.destroy(r.id).url, `¿Eliminar a ${r.name}?`);
</script>

<template>
    <Head title="Participantes de carrera" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Carreras"
            title="Participantes"
            subtitle="Personas inscritas a las carreras."
            :actions="[
                { label: 'Estadísticas', href: admin.registrations.stats().url, icon: ChartPie, variant: 'secondary' },
                ...(can('registrations.create') ? [{ label: 'Nuevo participante', href: admin.registrations.create().url, icon: Plus }] : []),
            ]"
        />

        <div class="pos-filters">
            <label v-if="branches.length > 1">
                Sucursal
                <select v-model="f.branch_id" class="admin-form-input" @change="search">
                    <option :value="null">Todas</option>
                    <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
            </label>
            <a v-if="pdfBranch" :href="admin.reports.registrations(pdfBranch).url" target="_blank" class="admin-btn admin-btn-secondary"><FileText :size="14" /> PDF de la sucursal</a>
            <span v-else class="muted">Elige una sucursal para generar su PDF.</span>
        </div>

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Nombre</th>
                            <th>Carrera</th>
                            <th v-if="branches.length > 1">Sucursal</th>
                            <th class="center">Edad</th>
                            <th class="center">Sexo</th>
                            <th class="center">Talla</th>
                            <th>Celular</th>
                            <th>Tipo</th>
                            <th class="num">Costo</th>
                            <th class="num">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in registers.data" :key="r.id">
                            <td>{{ r.created_at }}</td>
                            <td><strong>{{ r.name }}</strong></td>
                            <td>{{ r.race ?? '—' }}</td>
                            <td v-if="branches.length > 1">{{ r.branch ?? '—' }}</td>
                            <td class="center">{{ r.age ?? '—' }}</td>
                            <td class="center">{{ r.sex }}</td>
                            <td class="center"><span class="badge">{{ r.size }}</span></td>
                            <td>{{ r.cellphone || '—' }}</td>
                            <td>{{ r.type }}</td>
                            <td class="num">{{ money(r.cost) }}</td>
                            <td>
                                <div class="row-actions">
                                    <Link v-if="can('registrations.edit')" :href="admin.registrations.edit(r.id).url" class="action-btn action-btn-edit" title="Editar"><Pencil :size="14" /></Link>
                                    <button v-if="can('registrations.delete')" type="button" class="action-btn action-btn-delete" title="Eliminar" @click="remove(r)"><Trash2 :size="14" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!registers.data.length">
                            <td colspan="11" class="tbl-empty-cell"><EmptyState :icon="Flag" text="No hay participantes" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="registers.links" :total="registers.total" :from="registers.from" :to="registers.to" />
        </div>
    </div>
</template>
