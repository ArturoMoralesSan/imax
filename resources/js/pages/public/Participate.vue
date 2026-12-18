<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

import { http } from '@/lib/http';
import type { HttpError } from '@/lib/http';

type Letter = 'A' | 'B' | 'C' | 'D';
type Question = {
    id: number;
    question: string;
    type: 'multiple' | 'boolean';
    option_a: string | null;
    option_b: string | null;
    option_c: string | null;
    option_d: string | null;
};

/* Mismo diseño del sistema anterior (Participant.vue). Las respuestas se califican en el servidor. */
const props = defineProps<{
    giveaway: { id: number; name: string; description: string | null; questions: Question[] };
    action: string;
}>();

const INSTAGRAM_URL = 'https://www.instagram.com/imaxdgo/';

const questions = props.giveaway.questions;
const step = ref(0);
const instagram = ref('');
const questionIndex = ref(0);
const currentAnswer = ref('');
const answers = reactive<Record<number, string>>({});
const folio = ref('');
const allCorrect = ref(false);
const correct = ref<number[]>([]);
const finished = ref(false);
const loading = ref(false);
const error = ref('');

const currentQuestion = computed(() => questions[questionIndex.value] ?? null);

const optionsOf = (q: Question): { value: Letter; text: string }[] =>
    (['A', 'B', 'C', 'D'] as const)
        .map((value) => ({ value, text: q[`option_${value.toLowerCase()}` as 'option_a'] ?? '' }))
        .filter((option) => option.text);
const multipleOptions = computed(() => (currentQuestion.value ? optionsOf(currentQuestion.value) : []));

const progress = computed(() => {
    if (finished.value) {
        return 100;
    }

    return step.value < 2 || !questions.length ? 0 : Math.round(((questionIndex.value + 1) / questions.length) * 100);
});

/** "## " es un título y "* " un elemento de lista; lo demás, un párrafo. */
const formattedDescription = computed(() => {
    const escape = (text: string) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const lines = (props.giveaway.description ?? '')
        .split(/\r\n|\r|\n/)
        .map((line) => line.trim())
        .filter(Boolean);
    let html = '';
    let inList = false;

    for (const line of lines) {
        const item = /^\\?\*\s+(.*)$/.exec(line);

        if (Boolean(item) !== inList) {
            html += inList ? '</ul>' : '<ul>';
            inList = !inList;
        }

        if (item) {
            html += `<li>${escape(item[1])}</li>`;
        } else {
            html += line.startsWith('## ') ? `<h3>${escape(line.substring(3))}</h3>` : `<p>${escape(line)}</p>`;
        }
    }

    return html + (inList ? '</ul>' : '');
});

const resultQuestions = computed(() =>
    questions.map((question) => ({
        question,
        answer: answers[question.id],
        isCorrect: question.type !== 'multiple' || correct.value.includes(question.id),
    })),
);

const answerText = ({ question, answer }: { question: Question; answer?: string }) => {
    if (!answer) {
        return 'Sin respuesta';
    }

    if (question.type === 'multiple') {
        return `${answer}. ${optionsOf(question).find((o) => o.value === answer)?.text ?? ''}`;
    }

    return answer === 'yes' ? 'Sí' : 'No';
};

const nextStep = () => {
    error.value = '';

    if (step.value === 0) {
        step.value = 1;
    } else if (!instagram.value.trim()) {
        error.value = 'Escribe tu usuario de Instagram.';
    } else {
        step.value = 2;
    }
};

const answerMultiple = (value: string) => (currentAnswer.value = value);

const answerBoolean = (value: 'yes' | 'no') => {
    // Si responde "No", se le lleva a Instagram para que cumpla la actividad.
    if (value === 'no') {
        currentAnswer.value = '';
        window.location.href = INSTAGRAM_URL;

        return;
    }

    currentAnswer.value = value;
};

const finish = async () => {
    if (loading.value) {
        return;
    }

    loading.value = true;
    error.value = '';

    try {
        const result = await http<{ folio: string; all_correct: boolean; correct: number[] }>(props.action, {
            instagram: instagram.value.trim(),
            answers,
        });
        folio.value = result.folio;
        allCorrect.value = result.all_correct;
        correct.value = result.correct;
        finished.value = true;
    } catch (e) {
        const { status, errors, message } = e as HttpError;

        if (status === 422) {
            // Por ejemplo, el usuario de Instagram ya participó: se empieza de nuevo.
            error.value = Object.values(errors)[0]?.[0] ?? message ?? 'Revisa tus datos.';
            step.value = 1;
            questionIndex.value = 0;
            currentAnswer.value = '';
            Object.keys(answers).forEach((id) => delete answers[Number(id)]);
        } else {
            error.value = 'No fue posible registrar tu participación. Intenta nuevamente.';
        }
    } finally {
        loading.value = false;
    }
};

const nextQuestion = () => {
    if (!currentQuestion.value || !currentAnswer.value || loading.value) {
        return;
    }

    answers[currentQuestion.value.id] = currentAnswer.value;

    if (questionIndex.value < questions.length - 1) {
        questionIndex.value++;
        currentAnswer.value = '';
    } else {
        void finish();
    }
};
</script>

<template>
    <Head :title="`Participar | ${giveaway.name}`" />

    <div class="participant-app">

        <div class="participant-card">

            <div class="participant-header">

                <img
                    src="/img/imax-logo1.png"
                    alt="IMAX"
                    class="participant-logo"
                >

                <div class="participant-progress">

                    <div
                        class="participant-progress-bar"
                        :style="{ width: progress + '%' }"
                    ></div>

                </div>

            </div>

            <transition name="slide" mode="out-in">

                <!-- ========================================= -->
                <!-- PANTALLAS NORMALES -->
                <!-- ========================================= -->

                <div
                    v-if="!finished"
                    :key="step + '-' + questionIndex"
                >

                    <!-- ========================================= -->
                    <!-- PASO 0 -->
                    <!-- ========================================= -->

                    <div
                        v-if="step === 0"
                        class="participant-step"
                    >

                        <div class="participant-icon participant-icon-blue">

                            <svg
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    d="M20 12v8a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-8"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />

                                <path
                                    d="M3 7h18v5H3z"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linejoin="round"
                                />

                                <path
                                    d="M12 7v14"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                />

                                <path
                                    d="M12 7H8.5A2.5 2.5 0 1 1 11 4.5C11 3 12 3 12 3s1 0 1 1.5A2.5 2.5 0 1 1 15.5 7H12Z"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linejoin="round"
                                />
                            </svg>

                        </div>

                        <h1>
                            {{ giveaway.name }}
                        </h1>

                        <div
                            class="participant-description"
                            v-html="formattedDescription"
                        ></div>

                        <button
                            type="button"
                            class="participant-button"
                            @click="nextStep"
                        >
                            <span>
                                Comenzar
                            </span>

                            <svg
                                class="button-icon"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M5 12h14M13 6l6 6-6 6"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>

                        </button>

                    </div>

                    <!-- ========================================= -->
                    <!-- PASO 1 - INSTAGRAM -->
                    <!-- ========================================= -->

                    <div
                        v-else-if="step === 1"
                        class="participant-step"
                    >

                        <div class="participant-icon participant-icon-instagram">

                            <svg
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <rect
                                    x="3"
                                    y="3"
                                    width="18"
                                    height="18"
                                    rx="5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                />

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="4"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                />

                                <circle
                                    cx="17.5"
                                    cy="6.5"
                                    r="1"
                                    fill="currentColor"
                                />
                            </svg>

                        </div>

                        <h2>
                            Tu usuario de Instagram
                        </h2>

                        <p class="participant-text">
                            Escribe tu usuario de Instagram para continuar.
                        </p>

                        <div class="instagram-input">

                            <span>@</span>

                            <input
                                type="text"
                                v-model="instagram"
                                placeholder="usuario"
                                maxlength="255"
                                autocomplete="off"
                                @keyup.enter="nextStep"
                            >

                        </div>

                        <div
                            v-if="error"
                            class="participant-error"
                        >
                            {{ error }}
                        </div>

                        <button
                            type="button"
                            class="participant-button"
                            :disabled="loading"
                            @click="nextStep"
                        >

                            Continuar

                            <svg
                                class="button-icon"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    d="M5 12h14M13 6l6 6-6 6"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>

                        </button>

                    </div>

                    <!-- ========================================= -->
                    <!-- PREGUNTAS -->
                    <!-- ========================================= -->

                    <div
                        v-else-if="currentQuestion"
                        class="participant-step"
                    >

                        <div class="question-counter">

                            Reto

                            <strong>
                                {{ questionIndex + 1 }}
                            </strong>

                            de

                            <strong>
                                {{ questions.length }}
                            </strong>

                        </div>

                        <div class="participant-icon participant-icon-blue">

                            <!-- MULTIPLE -->

                            <svg
                                v-if="currentQuestion.type === 'multiple'"
                                viewBox="0 0 24 24"
                            >

                                <path
                                    d="M4 5h16M4 12h16M4 19h10"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                />

                                <circle
                                    cx="4"
                                    cy="5"
                                    r="1"
                                    fill="currentColor"
                                />

                                <circle
                                    cx="4"
                                    cy="12"
                                    r="1"
                                    fill="currentColor"
                                />

                                <circle
                                    cx="4"
                                    cy="19"
                                    r="1"
                                    fill="currentColor"
                                />

                            </svg>

                            <!-- BOOLEAN -->

                            <svg
                                v-else
                                viewBox="0 0 24 24"
                            >

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="9"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                />

                                <path
                                    d="m8 12 3 3 5-6"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />

                            </svg>

                        </div>

                        <h2>
                            {{ currentQuestion.question }}
                        </h2>

                        <!-- ========================================= -->
                        <!-- OPCIONES MULTIPLE -->
                        <!-- ========================================= -->

                        <div
                            v-if="currentQuestion.type === 'multiple'"
                            class="answers"
                        >

                            <button
                                v-for="option in multipleOptions"
                                :key="option.value"
                                type="button"
                                class="answer-button"
                                :class="{
                                    'answer-selected':
                                        currentAnswer === option.value
                                }"
                                @click="answerMultiple(option.value)"
                            >

                                <span class="answer-letter">
                                    {{ option.value }}
                                </span>

                                <span class="answer-text">
                                    {{ option.text }}
                                </span>

                                <span
                                    v-if="currentAnswer === option.value"
                                    class="answer-check"
                                >

                                    <svg viewBox="0 0 24 24">
                                        <path
                                            d="m5 12 4 4L19 6"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>

                                </span>

                            </button>

                        </div>

                        <!-- ========================================= -->
                        <!-- BOOLEAN -->
                        <!-- ========================================= -->

                        <div
                            v-else
                            class="boolean-options"
                        >

                            <button
                                type="button"
                                class="answer-button answer-boolean"
                                :class="{
                                    'answer-selected':
                                        currentAnswer === 'yes'
                                }"
                                @click="answerBoolean('yes')"
                            >

                                <span class="answer-icon answer-icon-success">

                                    <svg viewBox="0 0 24 24">
                                        <path
                                            d="m5 12 4 4L19 6"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>

                                </span>

                                <span class="answer-text">
                                    Sí
                                </span>

                            </button>

                            <button
                                type="button"
                                class="answer-button answer-boolean"
                                :class="{
                                    'answer-selected':
                                        currentAnswer === 'no'
                                }"
                                @click="answerBoolean('no')"
                            >

                                <span class="answer-icon answer-icon-danger">

                                    <svg viewBox="0 0 24 24">
                                        <path
                                            d="M6 6l12 12M18 6 6 18"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2.5"
                                            stroke-linecap="round"
                                        />
                                    </svg>

                                </span>

                                <span class="answer-text">
                                    No
                                </span>

                            </button>

                        </div>

                        <!-- ========================================= -->
                        <!-- CONTINUAR -->
                        <!-- ========================================= -->

                        <div
                            v-if="error"
                            class="participant-error"
                        >
                            {{ error }}
                        </div>

                        <div
                            v-if="currentAnswer"
                            class="question-next"
                        >

                            <button
                                type="button"
                                class="participant-button"
                                :disabled="loading"
                                @click="nextQuestion"
                            >

                                <span v-if="!loading">

                                    {{
                                        questionIndex < questions.length - 1
                                            ? 'Continuar'
                                            : 'Ver resultados'
                                    }}

                                    <svg
                                        class="button-icon"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            d="M5 12h14M13 6l6 6-6 6"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>

                                </span>

                                <span
                                    v-else
                                    class="loading-content"
                                >

                                    <svg
                                        class="spinner"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="9"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="3"
                                            stroke-linecap="round"
                                        />
                                    </svg>

                                    Guardando...

                                </span>

                            </button>

                        </div>

                    </div>

                    <!-- ========================================= -->
                    <!-- SIN PREGUNTAS -->
                    <!-- ========================================= -->

                    <div
                        v-else
                        class="participant-step"
                    >

                        <div class="participant-icon participant-icon-blue">

                            <svg viewBox="0 0 24 24">

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="9"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                />

                                <path
                                    d="M12 8v5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                />

                                <circle
                                    cx="12"
                                    cy="16.5"
                                    r="1"
                                    fill="currentColor"
                                />

                            </svg>

                        </div>

                        <h2>
                            No hay preguntas disponibles
                        </h2>

                        <p class="participant-text">
                            No hay preguntas de validación disponibles para este sorteo.
                        </p>

                        <button
                            type="button"
                            class="participant-button"
                            @click="finish"
                        >
                            Continuar
                        </button>

                    </div>

                </div>

                <!-- ========================================= -->
                <!-- RESUMEN / RESULTADO -->
                <!-- ========================================= -->

                <div
                    v-else
                    key="finished"
                    class="participant-step participant-finished"
                >

                    <!-- ========================================= -->
                    <!-- RESULTADO -->
                    <!-- ========================================= -->

                    <div
                        class="result-icon result-icon-success"
                    >

                        <svg viewBox="0 0 24 24">

                            <path
                                d="m5 12 4 4L19 6"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                        </svg>

                    </div>

                    <h1>
                        {{
                            allCorrect
                                ? '¡Felicidades! Has completado correctamente los retos'
                                : '¡Participación registrada!'
                        }}
                    </h1>

                    <p
                        v-if="allCorrect"
                        class="text-center result-message result-message-success"
                    >
                        Todas tus respuestas son correctas.
                    </p>

                    <p
                        v-else
                        class="text-center result-message result-message-consolation"
                    >
                        No ganaste el premio principal
                    </p>

                    <div
                        :class="allCorrect
                            ? 'folio-card'
                            : 'consolation-message'"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            class="folio-card-icon"
                        >

                            <rect
                                x="3"
                                y="5"
                                width="18"
                                height="14"
                                rx="2"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                            />

                            <path
                                d="M7 10h10M7 14h6"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                            />

                        </svg>

                        <br>

                        <p>

                            <strong>
                                Importante:
                            </strong>

                            <template v-if="allCorrect">

                                presenta este folio al equipo del stand
                                para validar tu participación y ganar.

                            </template>

                            <template v-else>

                                presenta este folio al equipo del stand
                                para recibir un
                                <strong>premio de consolación</strong>.

                            </template>

                        </p>

                    </div>

                    <!-- ========================================= -->
                    <!-- FOLIO -->
                    <!-- ========================================= -->

                    <p class="folio-label">
                        Tu folio
                    </p>

                    <div class="folio">
                        {{ folio }}
                    </div>

                    <!-- ========================================= -->
                    <!-- RESUMEN DE PREGUNTAS -->
                    <!-- ========================================= -->

                    <div class="answers-summary">

                        <div class="summary-title">
                            Resumen de tus respuestas
                        </div>

                        <div
                            v-for="item in resultQuestions"
                            :key="item.question.id"
                            class="summary-card"
                            :class="{
                                'summary-correct': item.isCorrect,

                                'summary-incorrect':
                                    item.question.type === 'multiple'
                                    && !item.isCorrect,

                                'summary-boolean':
                                    item.question.type !== 'multiple'
                            }"
                        >

                            <div class="summary-status">

                                <svg
                                    v-if="
                                        item.question.type !== 'multiple'
                                        || item.isCorrect
                                    "
                                    viewBox="0 0 24 24"
                                >

                                    <path
                                        d="m5 12 4 4L19 6"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />

                                </svg>

                                <svg
                                    v-else
                                    viewBox="0 0 24 24"
                                >

                                    <path
                                        d="M6 6l12 12M18 6 6 18"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2.5"
                                        stroke-linecap="round"
                                    />

                                </svg>

                            </div>

                            <div class="summary-content">

                                <div class="summary-question">
                                    {{ item.question.question }}
                                </div>

                                <div class="summary-answer">

                                    Tu respuesta:

                                    <strong>
                                        {{ answerText(item) }}
                                    </strong>

                                </div>

                                <!-- BOOLEAN -->

                                <div
                                    v-if="
                                        item.question.type !== 'multiple'
                                    "
                                    class="summary-boolean-label"
                                >
                                    Validación realizada
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </transition>

            <div
                v-if="!finished"
                class="participant-footer"
            >

                <span>
                    {{ progress }}%
                </span>

                <span>
                    IMAX Durango
                </span>

            </div>

        </div>

    </div>
</template>

<style scoped>

.participant-app {
    min-height: 90vh;
    padding: 25px 15px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.participant-card {
    width: 100%;
    max-width: 520px;
    background: #fff;
    border-radius: 28px;
    overflow: hidden;
    box-shadow:
        0 20px 60px rgba(0, 0, 0, .12);
}

.participant-header {
    padding: 25px 25px 12px;
}

.participant-logo {
    display: block;
    max-height: 90px;
    object-fit: contain;
    margin: 0 auto 22px;
}

.participant-progress {
    width: 100%;
    height: 6px;
    background: #edf0f3;
    border-radius: 20px;
    overflow: hidden;
}

.participant-progress-bar {
    height: 100%;
    background: linear-gradient(
        90deg,
        #409dcd,
        #55b8e8
    );
    border-radius: 20px;
    transition: width .45s ease;
}

.participant-step {
    padding: 35px 30px 40px;
    text-align: center;
}

.participant-icon {
    width: 82px;
    height: 82px;
    margin: 0 auto 22px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.participant-icon svg {
    width: 40px;
    height: 40px;
}

.participant-icon-blue {
    background: #eaf6fc;
    color: #409dcd;
}

.participant-icon-instagram {
    background: #f7edf8;
    color: #c13584;
}

.participant-step h1,
.participant-step h2 {
    margin: 0 0 15px;
    font-weight: 700;
    color: #20242a;
}

.participant-step h1 {
    font-size: 28px;
}

.participant-step h2 {
    font-size: 23px;
}

.participant-description {
    text-align: left;
    color: #626970;
    line-height: 1.65;
    margin: 25px 0 30px;
}

.participant-description p {
    margin: 0 0 12px;
}

.participant-description h3 {
    margin: 25px 0 12px;
    font-size: 19px;
    color: #20242a;
}

.participant-description ul {
    margin: 12px 0 20px;
    padding-left: 23px;
}

.participant-description li {
    margin-bottom: 10px;
}

.participant-text {
    color: #747b82;
    line-height: 1.6;
}

.participant-button {
    width: 100%;
    min-height: 54px;
    border: 0;
    border-radius: 15px;
    padding: 14px 20px;
    background: linear-gradient(
        135deg,
        #409dcd,
        #358dbb
    );
    color: #fff;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        opacity .2s ease;
    box-shadow:
        0 8px 20px rgba(64, 157, 205, .25);
}

.participant-button:hover {
    transform: translateY(-2px);
    box-shadow:
        0 12px 25px rgba(64, 157, 205, .32);
}

.participant-button:disabled {
    opacity: .6;
    cursor: not-allowed;
    transform: none;
}

.button-icon {
    width: 20px;
    height: 20px;
    vertical-align: middle;
    margin-left: 7px;
}

.loading-content {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
}

.spinner {
    width: 20px;
    height: 20px;
    animation: spin .8s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

.instagram-input {
    display: flex;
    align-items: center;
    margin: 25px 0 15px;
    border: 2px solid #e7eaed;
    border-radius: 15px;
    overflow: hidden;
    transition: border-color .2s;
}

.instagram-input:focus-within {
    border-color: #409dcd;
}

.instagram-input span {
    padding-left: 17px;
    font-size: 20px;
    font-weight: 600;
    color: #8a9198;
}

.instagram-input input {
    width: 100%;
    border: 0;
    outline: none;
    padding: 16px 12px;
    font-size: 17px;
    background: transparent;
}

.participant-error {
    color: #d9534f;
    margin-bottom: 15px;
    font-size: 14px;
}

.question-counter {
    color: #8a9198;
    font-size: 13px;
    margin-bottom: 20px;
}

.answers,
.boolean-options {
    margin-top: 25px;
}

.answer-button {
    width: 100%;
    min-height: 62px;
    display: flex;
    align-items: center;
    gap: 14px;
    text-align: left;
    border: 2px solid #edf0f2;
    background: #fff;
    border-radius: 15px;
    padding: 12px 15px;
    margin-bottom: 12px;
    cursor: pointer;
    font-size: 15px;
    transition:
        border-color .2s,
        background .2s,
        transform .2s;
}

.answer-button:hover {
    transform: translateY(-1px);
    border-color: #b9ddec;
}

.answer-selected {
    border-color: #409dcd;
    background: #eef8fd;
}

.answer-letter,
.answer-icon {
    min-width: 40px;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f3f5;
    font-weight: 700;
}

.answer-letter {
    border-radius: 50%;
    color: #555;
}

.answer-icon svg {
    width: 22px;
    height: 22px;
}

.answer-icon-success {
    background: #eaf8ef;
    color: #20a05a;
}

.answer-icon-danger {
    background: #fff0f0;
    color: #d9534f;
}

.answer-text {
    flex: 1;
    color: #34393f;
    font-weight: 600;
}

.answer-check {
    color: #409dcd;
}

.answer-check svg {
    width: 24px;
    height: 24px;
}

.question-next {
    margin-top: 20px;
}

/* ========================================= */
/* RESULTADO */
/* ========================================= */

.participant-finished {
    padding-top: 30px;
}

.result-icon {
    width: 75px;
    height: 75px;
    margin: 0 auto 18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.result-icon svg {
    width: 38px;
    height: 38px;
}

.result-icon-success {
    background: #e9f8ef;
    color: #20a05a;
}

.result-icon-consolation {
    background: #fff6df;
    color: #d99a00;
}

.result-message {
    line-height: 1.55;
    margin: 0 auto 18px;
    max-width: 430px;
}

.result-message-success {
    color: #20a05a;
}

.result-message-consolation {
    color: #6d7075;
}

/* ========================================= */
/* RESUMEN */
/* ========================================= */

.answers-summary {
    margin-top: 20px;
    text-align: left;
}

.summary-title {
    margin-bottom: 10px;
    color: #555d63;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
}

.summary-card {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    padding: 9px 10px;
    margin-bottom: 7px;
    border-radius: 10px;
    border: 1px solid #edf0f2;
    background: #fff;
}

.summary-status {
    width: 25px;
    height: 25px;
    min-width: 25px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.summary-status svg {
    width: 14px;
    height: 14px;
}

.summary-correct {
    border-color: #dcefe4;
    background: #f8fdf9;
}

.summary-correct .summary-status {
    background: #e4f7eb;
    color: #20a05a;
}

.summary-incorrect {
    border-color: #f3dddd;
    background: #fffafa;
}

.summary-incorrect .summary-status {
    background: #ffe8e8;
    color: #d9534f;
}

.summary-boolean {
    border-color: #e5edf2;
    background: #fafcfd;
}

.summary-boolean .summary-status {
    background: #eaf6fc;
    color: #409dcd;
}

.summary-content {
    flex: 1;
    min-width: 0;
}

.summary-question {
    color: #34393f;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.35;
    margin-bottom: 3px;
}

.summary-answer {
    color: #7a8187;
    font-size: 11px;
    line-height: 1.35;
}

.summary-answer strong {
    color: #4a5157;
}

.summary-correct-answer {
    margin-top: 3px;
    color: #d9534f;
    font-size: 10px;
}

.summary-correct-answer strong {
    font-weight: 700;
}

.summary-boolean-label {
    margin-top: 3px;
    color: #409dcd;
    font-size: 10px;
    font-weight: 600;
}

/* ========================================= */
/* FOLIO */
/* ========================================= */

.folio-label {
    margin-top: 25px;
    margin-bottom: 8px;
    color: #777;
}

.folio {
    padding: 16px;
    border-radius: 14px;
    background: #f4f7f9;
    color: #20242a;
    font-size: 28px;
    font-weight: 800;
    letter-spacing: 4px;
}

.folio-card,
.consolation-message {
    margin-top: 25px;
    padding: 18px;
    border-radius: 17px;
    line-height: 1.5;
}

.folio-card {
    background: #eef8fd;
    color: #409dcd;
}

.consolation-message {
    background: #fff7e6;
    color: #e6a23c;
}

.folio-card p,
.consolation-message p {
    margin: 5px 0 0;
    color: #64717a;
    line-height: 1.5;
    font-size: 14px;
}

.folio-card-icon {
    width: 28px;
    height: 28px;
    margin-bottom: 3px;
}

.folio-card p {
    margin: 5px 0 0;
    color: #64717a;
    line-height: 1.45;
    font-size: 13px;
}

/* ========================================= */
/* FOOTER */
/* ========================================= */

.participant-footer {
    display: flex;
    justify-content: space-between;
    padding: 15px 25px;
    border-top: 1px solid #eee;
    color: #999;
    font-size: 12px;
}

/* ========================================= */
/* TRANSICIÓN */
/* ========================================= */

.slide-enter-active,
.slide-leave-active {
    transition:
        opacity .25s ease,
        transform .25s ease;
}

.slide-enter {
    opacity: 0;
    transform: translateX(25px);
}

.slide-leave-to {
    opacity: 0;
    transform: translateX(-25px);
}

/* ========================================= */
/* MOBILE */
/* ========================================= */

@media (max-width: 480px) {

    .participant-app {
        padding: 0;
        align-items: stretch;
    }

    .participant-card {
        min-height: 100vh;
        border-radius: 0;
    }

    .participant-step {
        padding: 30px 20px 35px;
    }

    .participant-step h1 {
        font-size: 25px;
    }

    .participant-step h2 {
        font-size: 21px;
    }

    .summary-card {
        padding: 8px;
    }

    .summary-question {
        font-size: 11px;
    }

    .summary-answer {
        font-size: 10px;
    }

}

</style>
