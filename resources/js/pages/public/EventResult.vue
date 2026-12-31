<script setup lang="ts">
import { Head, useForm, usePoll } from '@inertiajs/vue3';
import { CircleCheck, Clock, TriangleAlert } from 'lucide-vue-next';
import { computed, watch } from 'vue';

import { money } from '@/lib/format';

const props = defineProps<{
    attendee: { name: string; status: 'paid' | 'pending' | 'interested'; amount: number; phase: string | null; folio: string | null; qr_url: string | null; emailed_to: string | null; whatsapp_url: string | null };
    event: { name: string; location: string | null; starts_at: string; image_url: string | null };
    rejected: boolean;
    retryUrl: string | null;
    eventsUrl: string;
}>();

const view = computed(() => {
    if (props.attendee.status === 'paid') {
        return {
            icon: CircleCheck,
            tone: 'ok',
            title: props.attendee.amount ? '¡Gracias por tu compra!' : '¡Gracias por acompañarnos!',
            text: `${props.attendee.name}, tu lugar está confirmado. Te esperamos en ${props.event.name}.`,
        };
    }

    if (props.attendee.status === 'pending' && !props.rejected) {
        return { icon: Clock, tone: 'wait', title: 'Esperando tu pago', text: 'Si ya pagaste, espera unos segundos: esta página se actualiza sola. No pagues de nuevo.' };
    }

    return {
        icon: TriangleAlert,
        tone: 'bad',
        title: 'Tu pago no se completó',
        text: props.retryUrl ? 'Puedes intentarlo otra vez; no hace falta llenar tus datos de nuevo.' : 'La venta de este evento ya cerró.',
    };
});

/* Mientras llega la confirmación de Mercado Pago. */
const { stop } = usePoll(5000, { only: ['attendee'] }, { autoStart: props.attendee.status === 'pending' });
watch(
    () => props.attendee.status,
    (status) => status !== 'pending' && stop(),
);

const form = useForm({});
const saleError = computed(() => (form.errors as Record<string, string>).sale);
const retry = () => props.retryUrl && form.post(props.retryUrl, { preserveState: true });
</script>

<template>
    <Head title="Tu lugar en el evento" />

    <main class="page">
        <article class="ticket">
            <img src="/img/imax-logo1.png" alt="IMAX" class="logo" />
            <img v-if="event.image_url && attendee.status === 'paid'" :src="event.image_url" :alt="`Cartel de ${event.name}`" class="poster" />
            <div class="outcome" :class="view.tone" role="status">
                <component :is="view.icon" :size="44" />
                <h1>{{ view.title }}</h1>
                <p>{{ view.text }}</p>
            </div>

            <div v-if="attendee.folio" class="folio">
                <span>Tu folio</span>
                <strong>{{ attendee.folio }}</strong>
                <img v-if="attendee.qr_url" :src="attendee.qr_url" alt="Código QR de tu entrada" width="220" height="220" />
                <span>Presenta este código en la entrada. Sirve una sola vez.</span>
            </div>

            <dl>
                <div><dt>Nombre</dt><dd>{{ attendee.name }}</dd></div>
                <div><dt>Evento</dt><dd>{{ event.name }}</dd></div>
                <div><dt>Fecha</dt><dd>{{ event.starts_at }}</dd></div>
                <div v-if="event.location"><dt>Lugar</dt><dd>{{ event.location }}</dd></div>
                <div><dt>{{ attendee.status === 'paid' ? 'Pagado' : 'Total' }}</dt><dd>{{ attendee.amount ? money(attendee.amount) : 'Sin costo' }}<template v-if="attendee.phase"> ({{ attendee.phase }})</template></dd></div>
            </dl>

            <p v-if="attendee.status === 'paid'" class="saved">
                {{ attendee.emailed_to ? `Enviamos la confirmación a ${attendee.emailed_to}. Si no la ves, revisa tu correo no deseado.` : 'Guarda esta página o toma una captura: el folio es tu comprobante.' }}
            </p>
            <p v-if="saleError" class="error" role="alert">{{ saleError }}</p>
            <button v-if="attendee.status !== 'paid' && retryUrl" type="button" :class="view.tone === 'bad' ? 'primary' : 'secondary'" :disabled="form.processing" @click="retry">
                {{ form.processing ? 'Un momento…' : view.tone === 'bad' ? 'Intentar de nuevo' : 'Aún no he pagado: ir a Mercado Pago' }}
            </button>
            <a v-if="attendee.whatsapp_url" :href="attendee.whatsapp_url" target="_blank" rel="noopener" class="whatsapp">Guardar en mi WhatsApp</a>
            <a :href="eventsUrl">Ver todos los eventos</a>
        </article>
    </main>
</template>

<style scoped>
.page {
    display: grid;
    min-height: 100vh;
    padding: 24px 16px;
    background: radial-gradient(circle at 85% 10%, #2f86b8, transparent 55%), #101a45;
    color: #1b2440;
    font-size: 15px;
    line-height: 1.5;
    place-items: center;
}

.ticket {
    display: grid;
    gap: 20px;
    width: 100%;
    max-width: 480px;
    padding: 28px;
    border-radius: 18px;
    background: #fff;
}

.logo {
    height: 56px;
    margin: 0 auto;
    object-fit: contain;
}

.outcome {
    display: grid;
    gap: 6px;
    justify-items: center;
    text-align: center;
}

.outcome p {
    margin: 0;
    color: #55607a;
}

.ok svg {
    color: #178a50;
}

.wait svg {
    color: #1c6f9c;
}

.bad svg {
    color: #b36b00;
}

h1 {
    margin: 0;
    font-size: 23px;
    font-weight: 700;
    line-height: 1.25;
}

dl {
    margin: 0;
    border-top: 1px solid #dde4ed;
}

dl div {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding: 10px 0;
    border-bottom: 1px solid #dde4ed;
}

dt {
    color: #55607a;
}

dd {
    margin: 0;
    font-weight: 600;
    text-align: right;
    overflow-wrap: anywhere;
}

.poster {
    width: 100%;
    max-height: 260px;
    border-radius: 12px;
    object-fit: contain;
}

.folio {
    display: grid;
    padding: 14px;
    border-radius: 12px;
    background: #eaf4fb;
    color: #4b5672;
    text-align: center;
}

.folio img {
    margin: 8px auto;
    border-radius: 10px;
}

.folio strong {
    color: #182962;
    font-size: 32px;
    font-weight: 800;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

.saved {
    margin: 0;
    color: #55607a;
    text-align: center;
}

button {
    min-height: 48px;
    border: 1px solid #182962;
    border-radius: 10px;
    background: #fff;
    color: #182962;
    font-weight: 700;
    cursor: pointer;
}

button.primary {
    background: #182962;
    color: #fff;
}

button:disabled {
    opacity: 0.6;
}

a {
    color: #1c6f9c;
    text-align: center;
    text-decoration: underline;
}

.whatsapp {
    display: grid;
    min-height: 48px;
    border-radius: 10px;
    background: #0b7a43;
    color: #fff;
    font-weight: 700;
    text-decoration: none;
    place-items: center;
}

.error {
    margin: 0;
    color: #b3202f;
}
</style>
