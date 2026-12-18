<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BadgeCheck, Copy, ExternalLink, Gift, Pencil, Plus, Trash2, UsersRound } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import { useCan } from '@/composables/useCan';
import { confirmDelete } from '@/lib/confirm';
import admin from '@/routes/admin';
import { participant } from '@/routes/giveaways';

type Giveaway = { id: number; name: string; active: boolean; questions_count: number; participants_count: number; starts_at: string | null; ends_at: string | null };

defineProps<{ giveaways: Giveaway[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            { title: 'Sorteos', href: admin.giveaways.index() },
        ],
    },
});

const can = useCan();
const copy = async (g: Giveaway) => {
    const url = new URL(participant(g.id).url, window.location.origin).href;

    try {
        await navigator.clipboard.writeText(url);
        toast.success('Enlace copiado.');
    } catch {
        // Sin https el navegador no permite copiar: se muestra para copiarlo a mano.
        window.prompt('Copia el enlace para participar:', url);
    }
};
const remove = (g: Giveaway) => confirmDelete(admin.giveaways.destroy(g.id).url, `¿Eliminar el sorteo "${g.name}"?`);
</script>

<template>
    <Head title="Sorteos" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Sorteos"
            title="Sorteos"
            subtitle="Dinámicas con preguntas, participantes y premios."
            :actions="[
                ...(can('giveaways.validate') ? [{ label: 'Validar participación', href: admin.giveaways.validator().url, icon: BadgeCheck, variant: 'secondary' as const }] : []),
                ...(can('giveaways.create') ? [{ label: 'Nuevo sorteo', href: admin.giveaways.create().url, icon: Plus }] : []),
            ]"
        />

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Inicio</th>
                            <th>Finalización</th>
                            <th class="center">Preguntas</th>
                            <th class="center">Participantes</th>
                            <th>Estado</th>
                            <th class="num">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="g in giveaways" :key="g.id">
                            <td><strong>{{ g.name }}</strong></td>
                            <td>{{ g.starts_at ?? '—' }}</td>
                            <td>{{ g.ends_at ?? '—' }}</td>
                            <td class="center">{{ g.questions_count }}</td>
                            <td class="center">{{ g.participants_count }}</td>
                            <td><span class="badge" :class="g.active ? 'badge-green' : ''">{{ g.active ? 'Activo' : 'Inactivo' }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <Link :href="admin.giveaways.participants(g.id).url" class="action-btn"><UsersRound :size="14" /> Participantes</Link>
                                    <a v-if="g.active" :href="participant(g.id).url" target="_blank" class="action-btn" title="Abrir la página para participar"><ExternalLink :size="14" /></a>
                                    <button v-if="g.active" type="button" class="action-btn" title="Copiar enlace para participar" @click="copy(g)"><Copy :size="14" /></button>
                                    <Link v-if="can('giveaways.edit')" :href="admin.giveaways.edit(g.id).url" class="action-btn action-btn-edit" title="Editar"><Pencil :size="14" /></Link>
                                    <button v-if="can('giveaways.delete')" type="button" class="action-btn action-btn-delete" title="Eliminar" @click="remove(g)"><Trash2 :size="14" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!giveaways.length">
                            <td colspan="7" class="tbl-empty-cell"><EmptyState :icon="Gift" text="No hay sorteos" sub="Crea el primero con el botón de arriba." /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
