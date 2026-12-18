<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

import FormField from '@/components/admin/FormField.vue';
import FormShell from '@/components/admin/FormShell.vue';
import admin from '@/routes/admin';

type Option = { id: number; name: string };

const props = defineProps<{
    registration: null | {
        id: number;
        race_id: number;
        branch_id: number;
        name: string;
        age: number | null;
        sex: string;
        size: string;
        cellphone: string | null;
        type: string;
        cost: number;
    };
    races: Option[];
    branches: Option[];
    sexes: Record<string, string>;
    sizes: string[];
    types: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Participantes', href: admin.registrations.index() },
            { title: 'Registro', href: '#' },
        ],
    },
});

const r = props.registration;
const form = useForm({
    race_id: r?.race_id ?? props.races[0]?.id ?? null,
    branch_id: r?.branch_id ?? (props.branches.length === 1 ? props.branches[0].id : null),
    name: r?.name ?? '',
    age: (r?.age ?? '') as number | string,
    sex: r?.sex ?? '',
    size: r?.size ?? '',
    cellphone: r?.cellphone ?? '',
    type: r?.type ?? '',
    cost: (r?.cost ?? '') as number | string,
});
const submit = () => (r ? form.put(admin.registrations.update(r.id).url) : form.post(admin.registrations.store().url));
</script>

<template>
    <FormShell
        eyebrow="Carreras"
        :title="registration ? 'Editar participante' : 'Nuevo participante'"
        :back="admin.registrations.index().url"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="admin-form-grid">
            <FormField label="Carrera" :error="form.errors.race_id">
                <select v-model="form.race_id" class="admin-form-input">
                    <option v-for="o in races" :key="o.id" :value="o.id">{{ o.name }}</option>
                </select>
            </FormField>
            <FormField label="Sucursal" :error="form.errors.branch_id">
                <select v-model="form.branch_id" class="admin-form-input">
                    <option :value="null" disabled>Elige una sucursal</option>
                    <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
            </FormField>
        </div>
        <FormField label="Nombre completo" :error="form.errors.name"><input v-model="form.name" type="text" maxlength="100" class="admin-form-input" /></FormField>
        <div class="admin-form-grid">
            <FormField label="Edad" optional :error="form.errors.age"><input v-model="form.age" type="number" min="1" max="120" class="admin-form-input" /></FormField>
            <FormField label="Sexo" :error="form.errors.sex">
                <select v-model="form.sex" class="admin-form-input">
                    <option value="" disabled>Elige una opción</option>
                    <option v-for="(label, key) in sexes" :key="key" :value="key">{{ label }}</option>
                </select>
            </FormField>
            <FormField label="Talla" :error="form.errors.size">
                <select v-model="form.size" class="admin-form-input">
                    <option value="" disabled>Elige una talla</option>
                    <option v-for="size in sizes" :key="size" :value="size">{{ size }}</option>
                </select>
            </FormField>
            <FormField label="Celular" optional :error="form.errors.cellphone"><input v-model="form.cellphone" type="tel" maxlength="20" class="admin-form-input" /></FormField>
            <FormField label="Tipo de carrera" :error="form.errors.type">
                <select v-model="form.type" class="admin-form-input">
                    <option value="" disabled>Elige un tipo</option>
                    <option v-for="(label, key) in types" :key="key" :value="key">{{ label }}</option>
                </select>
            </FormField>
            <FormField label="Costo" :error="form.errors.cost"><input v-model="form.cost" type="number" min="0" class="admin-form-input" /></FormField>
        </div>
    </FormShell>
</template>
