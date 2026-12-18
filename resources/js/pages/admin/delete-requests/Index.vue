<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import Pager from '@/components/shared/Pager.vue';
import { useCan } from '@/composables/useCan';
import { reviewDeletion } from '@/lib/confirm';
import { applyFilters, money, requestStatus } from '@/lib/format';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';

type DeletionRequest = {
    id: number;
    record_id: number;
    name: string;
    branch: string;
    type: string;
    value: string | number;
    reason: string | null;
    status: string;
    deleted_by: string | null;
    created_at: string;
};

const props = defineProps<{ requests: Paginated<DeletionRequest>; filters: { status: string | null } }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            { title: 'Eliminaciones', href: admin.deleteRequests.index() },
        ],
    },
});

const can = useCan();
const f = reactive({ ...props.filters });
const search = () => applyFilters(admin.deleteRequests.index().url, f);
const review = (r: DeletionRequest, action: 'approve' | 'reject') =>
    reviewDeletion({ approve: admin.deleteRequests.approve(r.id).url, reject: admin.deleteRequests.reject(r.id).url }, action, r);
</script>

<template>
    <Head title="Eliminaciones" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Control"
            title="Historial de eliminaciones"
            :subtitle="can('delete-requests.approve') ? 'Autoriza o rechaza lo que las sucursales piden eliminar.' : 'Seguimiento de lo que tu sucursal pidió eliminar.'"
        />

        <form class="pos-filters" @submit.prevent="search">
            <label>
                Estado
                <select v-model="f.status" class="admin-form-input" @change="search">
                    <option :value="null">Todas</option>
                    <option v-for="(s, key) in requestStatus" :key="key" :value="key">{{ s.label }}</option>
                </select>
            </label>
        </form>

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Registro</th>
                            <th>Nombre</th>
                            <th>Sucursal</th>
                            <th class="num">Valor</th>
                            <th>Motivo</th>
                            <th>Usuario</th>
                            <th>Estado</th>
                            <th v-if="can('delete-requests.approve')"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in requests.data" :key="r.id">
                            <td>{{ r.created_at }}</td>
                            <td style="text-transform: capitalize">{{ r.type }}<div class="muted">#{{ r.record_id }}</div></td>
                            <td>{{ r.name }}</td>
                            <td>{{ r.branch }}</td>
                            <td class="num">{{ money(r.value) }}</td>
                            <td style="max-width: 280px">{{ r.reason || '—' }}</td>
                            <td>{{ r.deleted_by || '—' }}</td>
                            <td><span class="badge" :class="requestStatus[r.status]?.badge">{{ requestStatus[r.status]?.label ?? r.status }}</span></td>
                            <td v-if="can('delete-requests.approve')">
                                <div v-if="r.status === 'pendiente'" class="row-actions">
                                    <button type="button" class="admin-btn admin-btn-success btn-sm" @click="review(r, 'approve')">Autorizar</button>
                                    <button type="button" class="admin-btn admin-btn-secondary btn-sm" @click="review(r, 'reject')">Rechazar</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!requests.data.length">
                            <td colspan="9" class="tbl-empty-cell"><EmptyState :icon="Trash2" text="No hay solicitudes" sub="Cuando una sucursal pida eliminar un registro, aparecerá aquí." /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="requests.links" :total="requests.total" :from="requests.from" :to="requests.to" />
        </div>
    </div>
</template>
