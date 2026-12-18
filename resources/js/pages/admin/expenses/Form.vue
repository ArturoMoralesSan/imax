<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

import FormField from '@/components/admin/FormField.vue';
import FormShell from '@/components/admin/FormShell.vue';
import admin from '@/routes/admin';

type Option = { id: number; name: string };

const props = defineProps<{
    expense: null | { id: number; date: string; branch_id: number; type_expense_id: number; person_name: string; amount: string | number };
    branches: Option[];
    types: Option[];
    today: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Gastos', href: admin.expenses.index() },
            { title: 'Registro', href: '#' },
        ],
    },
});

const e = props.expense;
const form = useForm({
    branch_id: e?.branch_id ?? (props.branches.length === 1 ? props.branches[0].id : null),
    type_expense_id: e?.type_expense_id ?? null,
    amount: e?.amount ?? '',
    person_name: e?.person_name ?? '',
});
const submit = () => (e ? form.put(admin.expenses.update(e.id).url) : form.post(admin.expenses.store().url));
</script>

<template>
    <FormShell
        eyebrow="Gastos"
        :title="expense ? 'Editar gasto' : 'Nuevo gasto'"
        subtitle="Registra una salida de dinero de la sucursal."
        :back="admin.expenses.index().url"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="admin-form-grid">
            <FormField label="Sucursal" :error="form.errors.branch_id">
                <select v-model="form.branch_id" class="admin-form-input">
                    <option :value="null" disabled>Elige una sucursal</option>
                    <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
            </FormField>
            <FormField label="Fecha"><input type="date" class="admin-form-input" :value="expense?.date ?? today" disabled /></FormField>
            <FormField label="Tipo de gasto" :error="form.errors.type_expense_id">
                <select v-model="form.type_expense_id" class="admin-form-input">
                    <option :value="null" disabled>Elige un tipo</option>
                    <option v-for="t in types" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
            </FormField>
            <FormField label="Monto" :error="form.errors.amount">
                <input v-model="form.amount" type="number" min="0" step="0.01" class="admin-form-input" />
            </FormField>
        </div>
        <FormField label="Nombre" help="Persona o comercio a quien se le pagó." :error="form.errors.person_name">
            <input v-model="form.person_name" type="text" maxlength="255" class="admin-form-input" />
        </FormField>
    </FormShell>
</template>
