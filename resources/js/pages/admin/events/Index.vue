<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, Eye, Pencil, Plus, ScanLine, Trash2 } from 'lucide-vue-next';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import Pager from '@/components/shared/Pager.vue';
import TaskProgress from '@/components/shared/TaskProgress.vue';
import { useCan } from '@/composables/useCan';
import { confirmDelete } from '@/lib/confirm';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';

type EventRow = {
    id: number;
    name: string;
    location: string | null;
    capacity: number | null;
    starts_at: string;
    image_url: string | null;
    tasks_count: number;
    done_count: number;
    paid_count: number;
    pending_count: number;
    interested_count: number;
};

defineProps<{ events: Paginated<EventRow> }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            { title: 'Eventos', href: admin.events.index() },
        ],
    },
});

const can = useCan();
const remove = (e: EventRow) => confirmDelete(admin.events.destroy(e.id).url, `¿Eliminar el evento "${e.name}"?`);
</script>

<template>
    <Head title="Eventos" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Eventos"
            title="Eventos"
            subtitle="Organización, asistentes y seguimiento de interesados."
            :actions="can('events.create') ? [{ label: 'Nuevo evento', href: admin.events.create().url, icon: Plus }] : []"
        />

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Evento</th>
                            <th>Fecha</th>
                            <th>Lugar</th>
                            <th>Avance del checklist</th>
                            <th>Lugares ocupados</th>
                            <th class="center">Pagados</th>
                            <th class="center">Pendientes</th>
                            <th class="center">Interesados</th>
                            <th class="num">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="e in events.data" :key="e.id">
                            <td>
                                <Link :href="admin.events.show(e.id).url" class="link event-name">
                                    <img v-if="e.image_url" :src="e.image_url" alt="" loading="lazy" />
                                    {{ e.name }}
                                </Link>
                            </td>
                            <td>{{ e.starts_at }}</td>
                            <td>{{ e.location ?? '—' }}</td>
                            <td>
                                <TaskProgress v-if="e.tasks_count" :done="e.done_count" :total="e.tasks_count" />
                                <span v-else class="muted">Sin tareas</span>
                            </td>
                            <td>
                                <TaskProgress v-if="e.capacity" :done="e.paid_count + e.pending_count" :total="e.capacity" label="Lugares ocupados" />
                                <span v-else class="muted">Sin límite</span>
                            </td>
                            <td class="center"><span class="badge badge-green">{{ e.paid_count }}</span></td>
                            <td class="center"><span class="badge badge-amber">{{ e.pending_count }}</span></td>
                            <td class="center"><span class="badge badge-blue">{{ e.interested_count }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <Link :href="admin.events.show(e.id).url" class="action-btn" title="Ver evento"><Eye :size="14" /></Link>
                                    <Link v-if="can('events.edit')" :href="admin.events.checkin.show(e.id).url" class="action-btn" title="Escanear QR"><ScanLine :size="14" /></Link>
                                    <Link v-if="can('events.edit')" :href="admin.events.edit(e.id).url" class="action-btn action-btn-edit" title="Editar"><Pencil :size="14" /></Link>
                                    <button v-if="can('events.delete')" type="button" class="action-btn action-btn-delete" title="Eliminar" @click="remove(e)"><Trash2 :size="14" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!events.data.length">
                            <td colspan="9" class="tbl-empty-cell"><EmptyState :icon="CalendarDays" text="No hay eventos" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="events.links" :total="events.total" :from="events.from" :to="events.to" />
        </div>
    </div>
</template>

<style scoped>
.event-name {
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.event-name img {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    object-fit: cover;
}
</style>
