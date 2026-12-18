<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

import FormField from '@/components/admin/FormField.vue';
import FormShell from '@/components/admin/FormShell.vue';
import admin from '@/routes/admin';

const props = defineProps<{
    doctor: null | {
        id: number;
        name: string;
        last_name: string;
        address: string | null;
        cp: string | null;
        email: string | null;
        tel: string | null;
        branch_id: number | null;
    };
    branches: { id: number; name: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Doctores', href: admin.doctors.index() },
            { title: 'Registro', href: '#' },
        ],
    },
});

const d = props.doctor;
const form = useForm({
    name: d?.name ?? '',
    last_name: d?.last_name ?? '',
    address: d?.address ?? '',
    cp: d?.cp ?? '',
    email: d?.email ?? '',
    tel: d?.tel ?? '',
    branch_id: d?.branch_id ?? null,
});
// La sucursal de alta solo se puede asignar si el doctor no tenía.
const needsBranch = d !== null && d.branch_id === null;
const submit = () => (d ? form.put(admin.doctors.update(d.id).url) : form.post(admin.doctors.store().url));
</script>

<template>
    <FormShell
        eyebrow="Doctores"
        :title="doctor ? 'Editar doctor' : 'Nuevo doctor'"
        subtitle="Datos de contacto del doctor."
        :back="admin.doctors.index().url"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="admin-form-grid">
            <FormField label="Nombre" :error="form.errors.name"><input v-model="form.name" type="text" maxlength="100" class="admin-form-input" /></FormField>
            <FormField label="Apellidos" :error="form.errors.last_name"><input v-model="form.last_name" type="text" maxlength="100" class="admin-form-input" /></FormField>
        </div>
        <div class="admin-form-grid">
            <FormField label="Dirección" :error="form.errors.address"><input v-model="form.address" type="text" maxlength="100" class="admin-form-input" /></FormField>
            <FormField label="Código postal" :error="form.errors.cp"><input v-model="form.cp" type="text" inputmode="numeric" maxlength="10" class="admin-form-input" /></FormField>
        </div>
        <div class="admin-form-grid">
            <FormField label="Correo" :error="form.errors.email"><input v-model="form.email" type="email" maxlength="100" class="admin-form-input" /></FormField>
            <FormField label="Teléfono" :error="form.errors.tel"><input v-model="form.tel" type="tel" maxlength="12" class="admin-form-input" /></FormField>
        </div>
        <FormField v-if="needsBranch" label="Sucursal" optional :error="form.errors.branch_id">
            <select v-model="form.branch_id" class="admin-form-input">
                <option :value="null">Sin asignar</option>
                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
        </FormField>
    </FormShell>
</template>
