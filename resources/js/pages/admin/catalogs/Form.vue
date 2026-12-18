<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

import FormField from '@/components/admin/FormField.vue';
import FormShell from '@/components/admin/FormShell.vue';

const props = defineProps<{
    catalog: string;
    title: string;
    singular: string;
    newLabel: string;
    item: null | { id: number; name: string; ending?: boolean };
}>();

const base = `/admin/${props.catalog}`;
const form = useForm({ name: props.item?.name ?? '', ending: Boolean(props.item?.ending) });
const submit = () => (props.item ? form.put(`${base}/${props.item.id}`) : form.post(base));
</script>

<template>
    <FormShell :eyebrow="title" :title="item ? `Editar ${singular}` : newLabel" :back="base" :processing="form.processing" @submit="submit">
        <FormField label="Nombre" :error="form.errors.name"><input v-model="form.name" type="text" maxlength="100" class="admin-form-input" /></FormField>

        <div v-if="catalog === 'branches'" class="admin-form-status">
            <div class="admin-form-status-content">
                <p class="admin-form-status-title">Cierre automático</p>
                <p class="admin-form-status-description">La sucursal se incluye en el cierre diario que se envía por correo.</p>
            </div>
            <label class="admin-switch">
                <input v-model="form.ending" type="checkbox" aria-label="Cierre automático" />
                <span class="admin-switch-slider"></span>
            </label>
        </div>
    </FormShell>
</template>
