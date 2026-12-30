<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { onBeforeUnmount, ref } from 'vue';

import FormField from '@/components/admin/FormField.vue';
import FormShell from '@/components/admin/FormShell.vue';
import admin from '@/routes/admin';

type Phase = { name: string; price: number | string; starts_at: string; ends_at: string };

const props = defineProps<{
    event: null | {
        id: number;
        name: string;
        description: string | null;
        location: string | null;
        starts_at: string;
        ends_at: string | null;
        price: number;
        capacity: number | null;
        is_public: boolean;
        phases: Phase[];
        image_url: string | null;
        image_mobile_url: string | null;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Eventos', href: admin.events.index() },
            { title: 'Registro', href: '#' },
        ],
    },
});

const e = props.event;
const back = e ? admin.events.show(e.id).url : admin.events.index().url;
const form = useForm({
    name: e?.name ?? '',
    description: e?.description ?? '',
    location: e?.location ?? '',
    starts_at: e?.starts_at ?? '',
    ends_at: e?.ends_at ?? '',
    price: (e?.price ?? '') as number | string,
    capacity: (e?.capacity ?? '') as number | string,
    is_public: e?.is_public ?? false,
    phases: (e?.phases ?? []).map((p) => ({ ...p })) as Phase[],
    image: null as File | null,
    image_mobile: null as File | null,
});

const addPhase = () => {
    const last = form.phases.at(-1);
    form.phases.push({ name: '', price: form.price, starts_at: last?.ends_at ?? '', ends_at: '' });
};
const removePhase = (i: number) => {
    form.phases.splice(i, 1);
    form.clearErrors();
};
const phaseError = (i: number, field: keyof Phase) => (form.errors as Record<string, string>)[`phases.${i}.${field}`];

type ImageField = 'image' | 'image_mobile';
const saved: Record<ImageField, string | null> = { image: e?.image_url ?? null, image_mobile: e?.image_mobile_url ?? null };
const preview = ref({ ...saved });
const release = (field: ImageField) => {
    const url = preview.value[field];

    if (url?.startsWith('blob:')) {
        URL.revokeObjectURL(url);
    }
};
const pick = (field: ImageField, ev: Event) => {
    const file = (ev.target as HTMLInputElement).files?.[0] ?? null;
    form[field] = file;
    release(field);
    preview.value[field] = file ? URL.createObjectURL(file) : saved[field];
};
onBeforeUnmount(() => {
    release('image');
    release('image_mobile');
});

const submit = () => {
    // PHP solo recibe archivos por POST: al editar se envía el método aparte.
    form.transform((data) => (e ? { ...data, _method: 'put' } : data)).post(e ? admin.events.update(e.id).url : admin.events.store().url, { forceFormData: true });
};
</script>

<template>
    <FormShell eyebrow="Eventos" :title="event ? 'Editar evento' : 'Nuevo evento'" :back="back" :processing="form.processing" @submit="submit">
        <FormField label="Nombre" :error="form.errors.name"><input v-model="form.name" type="text" maxlength="255" class="admin-form-input" /></FormField>
        <div class="admin-form-grid">
            <FormField label="Inicio" :error="form.errors.starts_at"><input v-model="form.starts_at" type="datetime-local" class="admin-form-input" /></FormField>
            <FormField label="Finalización" optional :error="form.errors.ends_at"><input v-model="form.ends_at" type="datetime-local" class="admin-form-input" /></FormField>
            <FormField label="Lugar" optional :error="form.errors.location"><input v-model="form.location" type="text" maxlength="255" class="admin-form-input" /></FormField>
            <FormField label="Precio por persona" optional :error="form.errors.price" help="Se usa cuando no hay momentos de venta.">
                <input v-model="form.price" type="number" min="0" step="0.01" class="admin-form-input" />
            </FormField>
            <FormField label="Capacidad de personas" optional :error="form.errors.capacity" help="Déjalo vacío si no hay límite.">
                <input v-model="form.capacity" type="number" min="1" step="1" class="admin-form-input" />
            </FormField>
        </div>
        <fieldset class="phases">
            <legend>Momentos de venta <small>(opcional)</small></legend>
            <p class="muted">Precio según la fecha, por ejemplo preventa y venta general. Fuera de estas fechas no se vende en la página. Si dos coinciden, aplica el que empezó después.</p>
            <div v-for="(p, i) in form.phases" :key="i" class="phase">
                <FormField label="Nombre" :error="phaseError(i, 'name')"><input v-model="p.name" type="text" maxlength="255" class="admin-form-input" placeholder="Ej. Preventa" /></FormField>
                <FormField label="Precio" :error="phaseError(i, 'price')"><input v-model="p.price" type="number" min="0" step="0.01" class="admin-form-input" /></FormField>
                <FormField label="Desde" :error="phaseError(i, 'starts_at')"><input v-model="p.starts_at" type="datetime-local" class="admin-form-input" /></FormField>
                <FormField label="Hasta" optional :error="phaseError(i, 'ends_at')"><input v-model="p.ends_at" type="datetime-local" class="admin-form-input" /></FormField>
                <button type="button" class="action-btn action-btn-delete remove" title="Quitar momento de venta" @click="removePhase(i)"><Trash2 :size="14" /></button>
            </div>
            <button type="button" class="admin-btn admin-btn-secondary" @click="addPhase"><Plus :size="14" /> Agregar momento de venta</button>
        </fieldset>
        <label class="publish">
            <input v-model="form.is_public" type="checkbox" />
            <span><strong>Publicar en la página de eventos</strong><small class="muted">Cualquiera podrá verlo, registrarse y pagar con Mercado Pago.</small></span>
        </label>
        <FormField label="Descripción" optional :error="form.errors.description">
            <textarea v-model="form.description" rows="5" maxlength="10000" class="admin-form-input admin-form-textarea" />
        </FormField>
        <FormField label="Imagen o cartel" optional :error="form.errors.image" help="JPG, PNG o WEBP de hasta 5 MB.">
            <input type="file" accept="image/jpeg,image/png,image/webp" class="admin-form-input" @change="pick('image', $event)" />
        </FormField>
        <img v-if="preview.image" :src="preview.image" alt="Vista previa del cartel" class="preview" />
        <FormField label="Cartel vertical para celular" optional :error="form.errors.image_mobile" help="Se muestra en celulares. Si no lo pones, se usa la imagen de arriba.">
            <input type="file" accept="image/jpeg,image/png,image/webp" class="admin-form-input" @change="pick('image_mobile', $event)" />
        </FormField>
        <img v-if="preview.image_mobile" :src="preview.image_mobile" alt="Vista previa del cartel vertical" class="preview" />
    </FormShell>
</template>

<style scoped>
.phases {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
    min-width: 0;
    padding: 14px;
    border: 1px solid var(--sc-page-border);
    border-radius: 12px;
}

.phases legend {
    padding: 0 6px;
    font-size: 13px;
    font-weight: 700;
}

.phases .muted,
.publish .muted {
    margin: 0;
    font-size: 12px;
}

.phase {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr)) 42px;
    align-items: start;
    gap: 14px 10px;
    width: 100%;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--sc-page-border-soft);
}

.phase :deep(.admin-form-group) {
    margin-bottom: 0;
}

.phase :deep(.field-label) {
    line-height: 20px;
}

/* A la altura del campo: 20px de etiqueta + 7px de separación. */
.remove {
    grid-row: 1;
    grid-column: -2 / -1;
    width: 42px;
    height: 42px;
    margin-top: 27px;
    padding: 0;
    justify-content: center;
}

@media (max-width: 1100px) {
    .phase {
        grid-template-columns: repeat(2, minmax(0, 1fr)) 42px;
    }

    .phase > :nth-child(odd):not(.remove) {
        grid-column: 1;
    }

    .phase > :nth-child(even) {
        grid-column: 2;
    }
}

@media (max-width: 560px) {
    .phase {
        grid-template-columns: minmax(0, 1fr) 42px;
    }

    .phase > :nth-child(n):not(.remove) {
        grid-column: 1;
    }
}

.publish {
    display: flex;
    margin-bottom: 21px;
    align-items: flex-start;
    gap: 10px;
    font-size: 13px;
    cursor: pointer;
}

.publish input {
    width: 18px;
    height: 18px;
}

.publish small {
    display: block;
}

.admin-form-textarea {
    min-height: 120px;
    padding-top: 10px;
    line-height: 1.6;
    resize: vertical;
}

/* Cerca de su propio campo y separada del siguiente. */
.preview {
    display: block;
    margin: -9px 0 28px;
    max-width: 260px;
    max-height: 320px;
    border: 1px solid var(--sc-page-border);
    border-radius: 12px;
    object-fit: contain;
}
</style>
