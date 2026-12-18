<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Building2, Flag, Shirt, UsersRound } from 'lucide-vue-next';
import { computed } from 'vue';

import PageHeader from '@/components/admin/PageHeader.vue';
import RankList from '@/components/shared/RankList.vue';
import { money } from '@/lib/format';
import admin from '@/routes/admin';

type Group = { name: string; total: number }[];

const props = defineProps<{
    count: number;
    amount: number;
    byType: Group;
    bySize: Group;
    bySex: Group;
    byBranch: { id: number; name: string; count: number; amount: number }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Participantes', href: admin.registrations.index() },
            { title: 'Estadísticas', href: admin.registrations.stats() },
        ],
    },
});

const rows = (group: Group) =>
    group.map((g) => ({ id: g.name, name: g.name, value: g.total, label: String(g.total), sub: `${((g.total / Math.max(props.count, 1)) * 100).toFixed(0)}%` }));
const branchRows = computed(() =>
    props.byBranch.map((b) => ({
        id: b.id,
        name: b.name,
        value: b.count,
        label: String(b.count),
        sub: money(b.amount),
        pdf: b.id ? admin.reports.registrations(b.id).url : undefined,
    })),
);
</script>

<template>
    <Head title="Estadísticas de carreras" />

    <div class="admin-page dash">
        <PageHeader eyebrow="Carreras" title="Estadísticas de participantes" subtitle="Inscritos por sucursal, tipo de carrera, talla y sexo." />

        <div class="kpi-grid">
            <div class="kpi accent-blue">
                <div class="kpi-label">Participantes</div>
                <div class="kpi-value">{{ count }}</div>
            </div>
            <div class="kpi accent-green">
                <div class="kpi-label">Recaudado</div>
                <div class="kpi-value">{{ money(amount) }}</div>
            </div>
        </div>

        <div class="cards-grid">
            <div class="panel dash-card">
                <div class="panel-header"><h2 class="panel-title">Por sucursal</h2></div>
                <RankList :rows="branchRows" :icon="Building2" empty="Sin participantes" />
            </div>
            <div class="panel dash-card">
                <div class="panel-header"><h2 class="panel-title">Por tipo de carrera</h2></div>
                <RankList :rows="rows(byType)" :icon="Flag" empty="Sin participantes" />
            </div>
            <div class="panel dash-card">
                <div class="panel-header"><h2 class="panel-title">Por talla</h2></div>
                <RankList :rows="rows(bySize)" :icon="Shirt" empty="Sin participantes" :limit="12" />
            </div>
            <div class="panel dash-card">
                <div class="panel-header"><h2 class="panel-title">Por sexo</h2></div>
                <RankList :rows="rows(bySex)" :icon="UsersRound" empty="Sin participantes" />
            </div>
        </div>
    </div>
</template>
