<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, UsersRound } from 'lucide-vue-next';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import Pager from '@/components/shared/Pager.vue';
import type { Paginated } from '@/lib/format';
import admin from '@/routes/admin';

type Participant = {
    id: number;
    folio: string;
    instagram: string;
    correct_answers: number;
    prize_type: string;
    prize_delivered: boolean;
    status: string;
    created_at: string;
};

defineProps<{ giveaway: { id: number; name: string }; questionsTotal: number; participants: Paginated<Participant> }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Sorteos', href: admin.giveaways.index() },
            { title: 'Participantes', href: '#' },
        ],
    },
});

const statuses: Record<string, { label: string; badge: string }> = {
    started: { label: 'Por validar', badge: 'badge-amber' },
    completed: { label: 'Completado', badge: 'badge-amber' },
    validated: { label: 'Validado', badge: 'badge-green' },
    delivered: { label: 'Entregado', badge: 'badge-green' },
};
const prizeBadge = (prize: string) => (prize === 'Premio principal' ? 'badge-green' : prize === 'Consolación' ? 'badge-amber' : '');
</script>

<template>
    <Head :title="`Participantes | ${giveaway.name}`" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Sorteos"
            title="Participantes"
            :subtitle="`${giveaway.name} · ${participants.total} ${participants.total === 1 ? 'participante' : 'participantes'}`"
            :actions="[{ label: 'Sorteos', href: admin.giveaways.index().url, icon: ArrowLeft, variant: 'secondary' }]"
        />

        <div class="panel">
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Instagram</th>
                            <th class="center">Respuestas correctas</th>
                            <th>Premio</th>
                            <th>Entregado</th>
                            <th>Estado</th>
                            <th>Registro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in participants.data" :key="p.id">
                            <td><strong>{{ p.folio }}</strong></td>
                            <td>@{{ p.instagram.replace(/^@/, '') }}</td>
                            <td class="center">{{ p.correct_answers }} / {{ questionsTotal }}</td>
                            <td><span class="badge" :class="prizeBadge(p.prize_type)">{{ p.prize_type }}</span></td>
                            <td>{{ p.prize_delivered ? 'Sí' : 'No' }}</td>
                            <td><span class="badge" :class="statuses[p.status]?.badge">{{ statuses[p.status]?.label ?? p.status }}</span></td>
                            <td>{{ p.created_at }}</td>
                        </tr>
                        <tr v-if="!participants.data.length">
                            <td colspan="7" class="tbl-empty-cell"><EmptyState :icon="UsersRound" text="Aún no hay participantes" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="participants.links" :total="participants.total" :from="participants.from" :to="participants.to" />
        </div>
    </div>
</template>
