<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

import FormField from '@/components/admin/FormField.vue';
import FormShell from '@/components/admin/FormShell.vue';
import SearchSelect from '@/components/admin/SearchSelect.vue';
import { money } from '@/lib/format';
import admin from '@/routes/admin';

type Option = { id: number; name: string };

const props = defineProps<{
    service: null | {
        id: number;
        folio: string;
        date: string;
        branch_id: number;
        rx_prev: number | null;
        patient: string;
        doctor_id: number | null;
        studies: number[];
        payments: { id: number; cost: string | number }[];
        print: string;
        no_rx: number | null;
    };
    branches: Option[];
    doctors: Option[];
    studies: Option[];
    payments: Option[];
    today: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Servicios', href: admin.services.index() },
            { title: 'Registro', href: '#' },
        ],
    },
});

const MAX_STUDIES = 4;
const MAX_PAYMENTS = 3;

const s = props.service;
const form = useForm({
    branch_id: s?.branch_id ?? (props.branches.length === 1 ? props.branches[0].id : null),
    rx_prev: (s?.rx_prev ?? '') as number | string,
    patient: s?.patient ?? '',
    doctor_id: s?.doctor_id ?? null,
    studies: (s?.studies.length ? [...s.studies] : [null]) as (number | null)[],
    payments: (s?.payments.length ? s.payments.map((p) => ({ ...p })) : [{ id: null, cost: '' }]) as { id: number | null; cost: string | number }[],
    print: s?.print ?? '',
    no_rx: (s?.no_rx ?? '') as number | string,
});
const error = (key: string) => (form.errors as Record<string, string>)[key];

/* Placas RX que le quedan a la sucursal: si no tiene, se capturan las nuevas. */
const rxLocked = ref(true);
let rxRequest = 0;
const loadRx = async (branchId: number | null) => {
    if (s || !branchId) {
        return;
    }

    const current = ++rxRequest;

    try {
        const response = await fetch(admin.services.rx(branchId).url, { headers: { Accept: 'application/json' } });
        const { rx } = (await response.json()) as { rx: number };

        if (current === rxRequest) {
            form.rx_prev = rx > 0 ? rx : '';
            rxLocked.value = rx > 0;
        }
    } catch {
        rxLocked.value = false;
    }
};
watch(() => form.branch_id, loadRx, { immediate: true });
watch(
    () => form.print,
    (print) => {
        if (print === 'No') {
            form.no_rx = '';
        }
    },
);

const total = computed(() => form.payments.reduce((sum, p) => sum + (Number(p.cost) || 0), 0));
const usedPayment = (id: number, index: number) => form.payments.some((p, i) => i !== index && p.id === id);

const submit = () => {
    const request = form.transform((data) => ({ ...data, no_rx: data.print === 'Sí' ? data.no_rx : null }));

    if (s) {
        request.put(admin.services.update(s.id).url, { preserveScroll: true });
    } else {
        request.post(admin.services.store().url, { preserveScroll: true });
    }
};
</script>

<template>
    <FormShell
        eyebrow="Servicios"
        :title="service ? `Editar servicio ${service.folio}` : 'Nuevo servicio'"
        subtitle="Datos del paciente, estudios realizados y forma de pago."
        :back="admin.services.index().url"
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
            <FormField label="Fecha">
                <input type="date" class="admin-form-input" :value="service?.date ?? today" disabled />
            </FormField>
            <FormField
                label="RX anterior"
                :error="form.errors.rx_prev"
                :help="rxLocked ? 'Placas que le quedan a la sucursal.' : 'La sucursal no tiene placas: escribe cuántas hay.'"
            >
                <input v-model="form.rx_prev" type="number" min="0" class="admin-form-input" :disabled="rxLocked" />
            </FormField>
        </div>

        <FormField label="Paciente" :error="form.errors.patient">
            <input v-model="form.patient" type="text" maxlength="160" class="admin-form-input" autocomplete="off" />
        </FormField>

        <FormField label="Doctor" optional :error="form.errors.doctor_id">
            <SearchSelect v-model="form.doctor_id" :options="doctors" placeholder="Escribe el nombre del doctor…" />
        </FormField>

        <fieldset class="rows">
            <legend>Estudios <small>hasta {{ MAX_STUDIES }}</small></legend>
            <div v-for="(_, i) in form.studies" :key="i" class="row-line">
                <div class="grow">
                    <select v-model="form.studies[i]" class="admin-form-input" :aria-label="`Estudio ${i + 1}`">
                        <option :value="null" disabled>Elige un estudio</option>
                        <option v-for="o in studies" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                    <p v-if="error(`studies.${i}`)" class="admin-form-error">{{ error(`studies.${i}`) }}</p>
                </div>
                <button v-if="form.studies.length > 1" type="button" class="admin-btn admin-btn-secondary" title="Quitar estudio" @click="form.studies.splice(i, 1)">
                    <Trash2 :size="14" />
                </button>
            </div>
            <p v-if="form.errors.studies" class="admin-form-error">{{ form.errors.studies }}</p>
            <button v-if="form.studies.length < MAX_STUDIES" type="button" class="admin-btn admin-btn-secondary btn-sm" @click="form.studies.push(null)">
                <Plus :size="13" /> Agregar estudio
            </button>
        </fieldset>

        <fieldset class="rows">
            <legend>Pagos <small>hasta {{ MAX_PAYMENTS }} formas de pago</small></legend>
            <div v-for="(p, i) in form.payments" :key="i" class="row-line">
                <div class="grow">
                    <select v-model="p.id" class="admin-form-input" :aria-label="`Forma de pago ${i + 1}`">
                        <option :value="null" disabled>Elige la forma de pago</option>
                        <option v-for="o in payments" :key="o.id" :value="o.id" :disabled="usedPayment(o.id, i)">{{ o.name }}</option>
                    </select>
                    <p v-if="error(`payments.${i}.id`)" class="admin-form-error">{{ error(`payments.${i}.id`) }}</p>
                </div>
                <div class="cost">
                    <input v-model="p.cost" type="number" min="0" step="0.01" placeholder="Costo" class="admin-form-input" :aria-label="`Costo ${i + 1}`" />
                    <p v-if="error(`payments.${i}.cost`)" class="admin-form-error">{{ error(`payments.${i}.cost`) }}</p>
                </div>
                <button v-if="form.payments.length > 1" type="button" class="admin-btn admin-btn-secondary" title="Quitar pago" @click="form.payments.splice(i, 1)">
                    <Trash2 :size="14" />
                </button>
            </div>
            <p v-if="form.errors.payments" class="admin-form-error">{{ form.errors.payments }}</p>
            <div class="rows-foot">
                <button v-if="form.payments.length < MAX_PAYMENTS" type="button" class="admin-btn admin-btn-secondary btn-sm" @click="form.payments.push({ id: null, cost: '' })">
                    <Plus :size="13" /> Agregar pago
                </button>
                <span class="total">Total <strong>{{ money(total) }}</strong></span>
            </div>
        </fieldset>

        <div class="admin-form-grid">
            <FormField label="Impresa" :error="form.errors.print">
                <select v-model="form.print" class="admin-form-input">
                    <option value="" disabled>Elige una opción</option>
                    <option value="Sí">Sí</option>
                    <option value="No">No</option>
                </select>
            </FormField>
            <FormField label="N° RX" :error="form.errors.no_rx" help="Placas utilizadas en la impresión.">
                <input v-model="form.no_rx" type="number" min="0" class="admin-form-input" :disabled="form.print !== 'Sí'" />
            </FormField>
        </div>
    </FormShell>
</template>

<style scoped>
.rows {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin: 0;
    padding: 16px;
    border: 1px solid var(--sc-page-border);
    border-radius: 12px;
    background: #fbfcfd;
}

/* float: saca la leyenda del borde del fieldset */
.rows legend {
    float: left;
    width: 100%;
    color: var(--sc-page-text);
    font-size: 13px;
    font-weight: 700;
}

.rows legend small {
    margin-left: 4px;
    color: var(--sc-page-text-secondary);
    font-weight: 400;
}

.rows > .btn-sm {
    align-self: flex-start;
}

.row-line {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.row-line .admin-form-input {
    width: 100%;
}

.grow {
    flex: 1;
    min-width: 0;
}

.cost {
    width: 150px;
}

.rows-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.total {
    margin-left: auto;
    color: var(--sc-page-text-secondary);
    font-size: 13px;
}

.total strong {
    margin-left: 6px;
    color: var(--sc-page-text);
    font-size: 17px;
}

@media (max-width: 560px) {
    .cost {
        width: 110px;
    }
}
</style>
