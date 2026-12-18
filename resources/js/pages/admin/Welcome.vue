<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BadgeCheck } from 'lucide-vue-next';

import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import { useCan } from '@/composables/useCan';
import admin from '@/routes/admin';

const page = usePage<{ auth: { user: { name: string } } }>();
const can = useCan();
</script>

<template>
    <Head title="Panel" />

    <div class="admin-page">
        <PageHeader eyebrow="IMAX Durango" :title="`Hola, ${page.props.auth.user.name.split(' ')[0]}`" subtitle="Elige una opción del menú para comenzar." />
        <div class="panel">
            <EmptyState :icon="BadgeCheck" text="Bienvenido al sistema" sub="En el menú encontrarás las secciones a las que tienes acceso." />
            <p v-if="can('giveaways.validate')" class="text-center" style="padding-bottom: 28px">
                <Link :href="admin.giveaways.validator().url" class="admin-btn admin-btn-primary"><BadgeCheck :size="14" /> Validar participación</Link>
            </p>
        </div>
    </div>
</template>
