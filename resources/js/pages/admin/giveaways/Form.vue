<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-vue-next';

import FormField from '@/components/admin/FormField.vue';
import FormShell from '@/components/admin/FormShell.vue';
import admin from '@/routes/admin';

type Question = {
    id: number | null;
    question: string;
    type: 'multiple' | 'boolean';
    show_user: boolean;
    option_a: string | null;
    option_b: string | null;
    option_c: string | null;
    option_d: string | null;
    correct_option: string | null;
};

const props = defineProps<{
    giveaway: null | {
        id: number;
        name: string;
        description: string | null;
        active: boolean;
        starts_at: string | null;
        ends_at: string | null;
        participants_count: number;
        questions: Question[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Sorteos', href: admin.giveaways.index() },
            { title: 'Registro', href: '#' },
        ],
    },
});

const blank = (): Question => ({ id: null, question: '', type: 'multiple', show_user: true, option_a: '', option_b: '', option_c: '', option_d: '', correct_option: null });
const letters = ['A', 'B', 'C', 'D'] as const;
const optionKey = (letter: (typeof letters)[number]) => `option_${letter.toLowerCase()}` as 'option_a' | 'option_b' | 'option_c' | 'option_d';

const g = props.giveaway;
const form = useForm({
    name: g?.name ?? '',
    description: g?.description ?? '',
    active: g?.active ?? true,
    starts_at: g?.starts_at ?? '',
    ends_at: g?.ends_at ?? '',
    questions: g?.questions.length ? g.questions.map((q) => ({ ...q, show_user: Boolean(q.show_user) })) : [blank()],
});
const error = (key: string) => (form.errors as Record<string, string>)[key];

const move = (index: number, step: number) => {
    const [question] = form.questions.splice(index, 1);
    form.questions.splice(index + step, 0, question);
    form.clearErrors();
};
const submit = () => {
    const options = { preserveScroll: 'errors' as const };

    if (g) {
        form.put(admin.giveaways.update(g.id).url, options);
    } else {
        form.post(admin.giveaways.store().url, options);
    }
};
</script>

<template>
    <FormShell
        eyebrow="Sorteos"
        :title="giveaway ? 'Editar sorteo' : 'Nuevo sorteo'"
        subtitle="Configura la dinámica y sus preguntas."
        :back="admin.giveaways.index().url"
        :processing="form.processing"
        @submit="submit"
    >
        <div v-if="giveaway?.participants_count" class="alert alert-warn">
            Este sorteo ya tiene {{ giveaway.participants_count }} participantes. Si quitas una pregunta se borran sus respuestas.
        </div>

        <FormField label="Nombre" :error="form.errors.name"><input v-model="form.name" type="text" maxlength="255" class="admin-form-input" /></FormField>

        <FormField label="Descripción" optional :error="form.errors.description" help="Empieza una línea con «## » para un título o con «* » para un elemento de lista.">
            <textarea v-model="form.description" rows="7" class="admin-form-input admin-form-textarea" />
        </FormField>

        <div class="admin-form-grid">
            <FormField label="Inicio" :error="form.errors.starts_at"><input v-model="form.starts_at" type="datetime-local" class="admin-form-input" /></FormField>
            <FormField label="Finalización" :error="form.errors.ends_at"><input v-model="form.ends_at" type="datetime-local" class="admin-form-input" /></FormField>
        </div>

        <div class="admin-form-status">
            <div class="admin-form-status-content">
                <p class="admin-form-status-title">Sorteo activo</p>
                <p class="admin-form-status-description">La página para participar solo abre mientras está activo. Las fechas son informativas.</p>
            </div>
            <label class="admin-switch">
                <input v-model="form.active" type="checkbox" aria-label="Sorteo activo" />
                <span class="admin-switch-slider"></span>
            </label>
        </div>

        <h2 class="panel-title">Preguntas</h2>
        <p v-if="form.errors.questions" class="admin-form-error">{{ form.errors.questions }}</p>

        <section v-for="(q, i) in form.questions" :key="q.id ?? `n${i}`" class="question">
            <header>
                <strong>Pregunta {{ i + 1 }}</strong>
                <div class="row-actions">
                    <button type="button" class="action-btn" title="Subir" :disabled="i === 0" @click="move(i, -1)"><ArrowUp :size="14" /></button>
                    <button type="button" class="action-btn" title="Bajar" :disabled="i === form.questions.length - 1" @click="move(i, 1)"><ArrowDown :size="14" /></button>
                    <button v-if="form.questions.length > 1" type="button" class="action-btn action-btn-delete" title="Quitar" @click="form.questions.splice(i, 1)"><Trash2 :size="14" /></button>
                </div>
            </header>

            <FormField label="Pregunta" :error="error(`questions.${i}.question`)"><input v-model="q.question" type="text" maxlength="500" class="admin-form-input" /></FormField>

            <div class="admin-form-grid">
                <FormField label="Tipo" :error="error(`questions.${i}.type`)">
                    <select v-model="q.type" class="admin-form-input">
                        <option value="multiple">Opción múltiple</option>
                        <option value="boolean">Actividad que confirma el personal (Sí / No)</option>
                    </select>
                </FormField>
                <FormField label="¿La ve el participante?" :help="q.show_user ? 'Cuenta para el premio principal.' : 'Solo la ve el personal y no cambia el premio.'">
                    <select v-model="q.show_user" class="admin-form-input">
                        <option :value="true">Sí</option>
                        <option :value="false">No</option>
                    </select>
                </FormField>
            </div>

            <div v-if="q.type === 'multiple'" class="options">
                <div v-for="letter in letters" :key="letter">
                    <div class="option" :class="{ correct: q.correct_option === letter }">
                        <label :title="`Marcar ${letter} como correcta`">
                            <input v-model="q.correct_option" type="radio" :name="`correct-${i}`" :value="letter" />
                            {{ letter }}
                        </label>
                        <input v-model="q[optionKey(letter)]" type="text" maxlength="500" class="admin-form-input" :placeholder="`Opción ${letter}`" :aria-label="`Opción ${letter}`" />
                    </div>
                    <p v-if="error(`questions.${i}.${optionKey(letter)}`)" class="admin-form-error">{{ error(`questions.${i}.${optionKey(letter)}`) }}</p>
                </div>
                <p class="admin-form-help">Marca el círculo de la respuesta correcta.</p>
                <p v-if="error(`questions.${i}.correct_option`)" class="admin-form-error">{{ error(`questions.${i}.correct_option`) }}</p>
            </div>
        </section>

        <div>
            <button type="button" class="admin-btn admin-btn-secondary" @click="form.questions.push(blank())"><Plus :size="14" /> Agregar pregunta</button>
        </div>
    </FormShell>
</template>

<style scoped>
.admin-form-textarea {
    min-height: 150px;
    line-height: 1.6;
    resize: vertical;
}

.question {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 18px;
    border: 1px solid var(--sc-page-border);
    border-radius: 12px;
    background: #fbfcfd;
}

.question header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.question .action-btn:disabled {
    opacity: 0.35;
}

.options {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.option {
    display: flex;
    align-items: center;
    gap: 10px;
}

.option label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    width: 46px;
    font-weight: 700;
    cursor: pointer;
}

.option .admin-form-input {
    flex: 1;
}

.option.correct label {
    color: #067647;
}

.option.correct .admin-form-input {
    border-color: #12a07f;
    background: #f2fbf8;
}
</style>
