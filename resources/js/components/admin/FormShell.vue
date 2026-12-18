<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from 'lucide-vue-next';

/** Encabezado, tarjeta y botones de las pantallas de alta y edición. */
defineProps<{
    eyebrow: string;
    title: string;
    subtitle?: string;
    back: string;
    processing: boolean;
    submitLabel?: string;
}>();

defineEmits<{ submit: [] }>();
</script>

<template>
    <Head :title="title" />

    <div class="admin-page">
        <header class="admin-page-header">
            <div>
                <p class="admin-page-eyebrow">{{ eyebrow }}</p>
                <h1 class="admin-page-title">{{ title }}</h1>
                <p v-if="subtitle" class="admin-page-subtitle">{{ subtitle }}</p>
            </div>
            <div class="admin-page-header-actions">
                <Link :href="back" class="admin-btn admin-btn-secondary"><ArrowLeft :size="14" /> Regresar</Link>
            </div>
        </header>

        <div class="admin-form-card">
            <form class="admin-form" novalidate @submit.prevent="$emit('submit')">
                <slot />

                <div class="admin-form-actions">
                    <Link :href="back" class="admin-btn admin-btn-secondary">Cancelar</Link>
                    <button type="submit" class="admin-btn admin-btn-primary" :disabled="processing">
                        <span v-if="processing" class="admin-btn-loader" />
                        <Save v-else :size="14" />
                        {{ processing ? 'Guardando…' : (submitLabel ?? 'Guardar') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
