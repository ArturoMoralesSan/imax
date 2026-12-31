<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import type { Html5Qrcode } from 'html5-qrcode';
import { ArrowLeft, Camera, CircleCheck, CircleX, ScanLine, Search, TriangleAlert } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';

import { money } from '@/lib/format';
import { http } from '@/lib/http';
import type { HttpError } from '@/lib/http';
import admin from '@/routes/admin';

type Result = 'ok' | 'used' | 'unpaid' | 'other_event' | 'unknown';
type Status = 'paid' | 'pending' | 'interested';
type Person = { id: number; name: string; email: string | null; phone: string | null; folio: string | null; status: Status; amount: number; checked_in_at: string | null };
type Counts = { entered: number; paid: number };
type Scan = {
    result: Result;
    attendee: { name: string; folio: string | null; phase: string | null; profile: string | null; event: string; checked_in_at: string | null } | null;
    counts: Counts;
};

const props = defineProps<{ event: { id: number; name: string; starts_at: string }; counts: Counts; statuses: Record<Status, string> }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Eventos', href: admin.events.index() },
            { title: 'Escanear QR', href: '#' },
        ],
    },
});

const counts = ref(props.counts);
const scan = ref<Scan | null>(null);
const failure = ref('');
const loading = ref(false);
const mode = ref<'scan' | 'search'>('scan');

/* Quien no trae su QR */
const query = ref('');
const people = ref<Person[] | null>(null);
const searching = ref(false);
const searchError = ref('');
const badges: Record<Status, string> = { paid: 'badge-green', pending: 'badge-amber', interested: 'badge-blue' };
const search = async () => {
    searching.value = true;
    searchError.value = '';

    try {
        people.value = (await http<{ attendees: Person[] }>(admin.events.checkin.search(props.event.id).url, { q: query.value })).attendees;
    } catch (e) {
        people.value = null;
        searchError.value = (e as HttpError).message || 'No se pudo buscar. Intenta de nuevo.';
    } finally {
        searching.value = false;
    }
};
const clearSearch = () => {
    query.value = '';
    people.value = null;
    searchError.value = '';
};

const view = computed(() => {
    if (failure.value) {
        return { tone: 'warn', icon: TriangleAlert, title: 'No se revisó', text: failure.value };
    }

    const a = scan.value?.attendee;

    switch (scan.value?.result) {
        case 'ok':
            return { tone: 'ok', icon: CircleCheck, title: 'Adelante', text: 'Entrada registrada.' };
        case 'used':
            return { tone: 'bad', icon: CircleX, title: 'Este QR ya se usó', text: `Entró el ${a?.checked_in_at}.` };
        case 'unpaid':
            return { tone: 'warn', icon: TriangleAlert, title: 'Sin pago', text: 'Esta compra no está pagada.' };
        case 'other_event':
            return { tone: 'bad', icon: CircleX, title: 'Es de otro evento', text: a?.event ?? '' };
        case 'unknown':
            return { tone: 'bad', icon: CircleX, title: 'No existe', text: 'El código no corresponde a ninguna compra.' };
        default:
            return null;
    }
});

/* Cámara */
const cameraOn = ref(false);
const cameraError = ref('');
let scanner: Html5Qrcode | null = null;
let left = false;

/* El video se agranda hasta llenar el espacio; con transform la librería sigue leyendo sin deformarlo. */
const stage = useTemplateRef('stage');
const zoom = ref(1);
const fit = () => {
    const video = stage.value?.querySelector('video');

    // Al girar el teléfono el video conserva su ancho: se ajusta a los dos lados.
    if (stage.value?.clientHeight && video?.clientHeight) {
        zoom.value = Math.max(stage.value.clientWidth / video.clientWidth, stage.value.clientHeight / video.clientHeight);
    }
};

/* La cámara solo lee en su pestaña y sin un resultado en pantalla: así nadie pasa con el de la persona anterior. */
const reading = computed(() => mode.value === 'scan' && !loading.value && !view.value);
const syncCamera = () => {
    if (!scanner) {
        return;
    }

    // 2 = leyendo, 3 = en pausa.
    const state = scanner.getState() as number;

    if (reading.value && state === 3) {
        scanner.resume();
    } else if (!reading.value && state === 2) {
        scanner.pause(true);
    }
};
watch(reading, syncCamera, { flush: 'sync' });
watch(mode, fit, { flush: 'post' });

const check = async (code: string) => {
    if (loading.value) {
        return;
    }

    loading.value = true;
    failure.value = '';

    try {
        scan.value = await http<Scan>(admin.events.checkin.store(props.event.id).url, { code });
        counts.value = scan.value.counts;
        clearSearch();
        navigator.vibrate?.(scan.value.result === 'ok' ? 120 : [120, 80, 120]);
    } catch (e) {
        failure.value = (e as HttpError).message || 'No se pudo revisar el código. Intenta de nuevo.';
    } finally {
        loading.value = false;
    }
};

const next = () => {
    scan.value = null;
    failure.value = '';
};

/** La librería tarda en pausarse: lo que lea fuera de su pestaña se ignora. */
const onRead = (code: string) => {
    if (reading.value) {
        void check(code);
    }
};

const startCamera = async () => {
    cameraError.value = '';

    if (!window.isSecureContext) {
        cameraError.value = 'El navegador solo permite la cámara si el sitio se abre con https. Mientras tanto, puedes buscar a la persona.';

        return;
    }

    try {
        const { Html5Qrcode, Html5QrcodeSupportedFormats } = await import('html5-qrcode');
        const reader = new Html5Qrcode('qr-reader', { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE], verbose: false });
        await reader.start({ facingMode: 'environment' }, { fps: 10 }, onRead, undefined);

        // Se salió de la pantalla mientras se pedía el permiso.
        if (left) {
            await reader.stop();

            return;
        }

        scanner = reader;
        cameraOn.value = true;
        syncCamera();
        fit();
    } catch {
        cameraError.value = 'No se pudo abrir la cámara. Revisa el permiso del navegador.';
    }
};

onMounted(() => {
    void startCamera();
    window.addEventListener('resize', fit);
});
onBeforeUnmount(() => {
    left = true;
    window.removeEventListener('resize', fit);
    scanner?.stop().catch(() => undefined);
});
</script>

<template>
    <Head :title="`Escanear QR: ${event.name}`" />

    <div class="admin-page">
        <!-- En el teléfono ocupa toda la pantalla, como una app; en computadora es una tarjeta. -->
        <div class="door">
            <header class="top">
                <Link :href="admin.events.show(event.id).url" class="back" aria-label="Volver al evento"><ArrowLeft :size="22" /></Link>
                <div class="title">
                    <h1>{{ event.name }}</h1>
                    <p>{{ event.starts_at }}</p>
                </div>
                <p class="count" :aria-label="`${counts.entered} de ${counts.paid} ya entraron`"><strong>{{ counts.entered }}</strong>/{{ counts.paid }}<small>entraron</small></p>
            </header>
            <div class="bar" aria-hidden="true"><span :style="{ width: `${counts.paid ? (counts.entered / counts.paid) * 100 : 0}%` }" /></div>

            <section v-show="mode === 'scan'" ref="stage" class="stage">
                <div id="qr-reader" :style="{ transform: `translateY(-50%) scale(${zoom})` }" />
                <template v-if="cameraOn">
                    <div class="frame" aria-hidden="true"><i /><i /><i /><i /></div>
                    <p class="hint" role="status">{{ loading ? 'Revisando…' : 'Apunta al código QR' }}</p>
                </template>
                <div v-else class="camera-off">
                    <Camera :size="44" :stroke-width="1.5" />
                    <p>{{ cameraError || 'Abriendo la cámara…' }}</p>
                    <button v-if="cameraError" type="button" class="light" @click="startCamera">Reintentar</button>
                    <button v-if="cameraError" type="button" class="ghost" @click="mode = 'search'">Buscar a la persona</button>
                </div>
            </section>

            <section v-show="mode === 'search'" class="search">
                <form @submit.prevent="search">
                    <input v-model="query" type="search" maxlength="255" enterkeyhint="search" placeholder="Correo, nombre, teléfono o folio" aria-label="Buscar a la persona" autocapitalize="none" autocomplete="off" />
                    <button type="submit" :disabled="searching || query.trim().length < 3" :aria-label="searching ? 'Buscando' : 'Buscar'"><Search :size="22" /></button>
                </form>
                <p v-if="searchError" class="empty error" role="alert">{{ searchError }}</p>
                <p v-else-if="searching" class="empty" role="status">Buscando…</p>
                <p v-else-if="!people" class="empty">Si la persona no trae su QR, búscala con al menos 3 letras o números.</p>
                <p v-else-if="!people.length" class="empty" role="status">Nadie con esos datos en este evento.</p>
                <ul v-else>
                    <li v-for="p in people" :key="p.id">
                        <div class="person">
                            <strong>{{ p.name }}</strong>
                            <span class="badge" :class="badges[p.status]">{{ statuses[p.status] }}</span>
                        </div>
                        <p v-if="p.email">{{ p.email }}</p>
                        <p v-if="p.phone">{{ p.phone }}</p>
                        <p>{{ [p.folio, p.amount ? money(p.amount) : 'Sin costo'].filter(Boolean).join(' · ') }}</p>
                        <p v-if="p.status !== 'paid'" class="state">{{ p.status === 'pending' ? 'Su pago está pendiente: aún no puede entrar.' : 'No ha pagado: aún no puede entrar.' }}</p>
                        <p v-else-if="p.checked_in_at" class="state used">Ya entró el {{ p.checked_in_at }}</p>
                        <button v-else-if="p.folio" type="button" class="enter" :disabled="loading" @click="check(p.folio)">Registrar entrada</button>
                    </li>
                </ul>
            </section>

            <nav class="modes" aria-label="Forma de registrar la entrada">
                <button type="button" :aria-pressed="mode === 'scan'" @click="mode = 'scan'"><ScanLine :size="22" /> Escanear</button>
                <button type="button" :aria-pressed="mode === 'search'" @click="mode = 'search'"><Search :size="22" /> Buscar</button>
            </nav>

            <!-- Cubre todo: el color se distingue de lejos y no se confunde con la persona siguiente. -->
            <div v-if="view" class="result" :class="view.tone">
                <div class="verdict" role="alert">
                    <component :is="view.icon" :size="112" :stroke-width="1.6" />
                    <h2>{{ view.title }}</h2>
                    <p>{{ view.text }}</p>
                    <div v-if="scan?.attendee && !failure" class="who">
                        <strong>{{ scan.attendee.name }}</strong>
                        <span>{{ [scan.attendee.folio, scan.attendee.profile, scan.attendee.phase].filter(Boolean).join(' · ') }}</span>
                    </div>
                </div>
                <button type="button" class="next" @click="next">{{ mode === 'scan' ? 'Escanear siguiente' : 'Buscar a otra persona' }}</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
h1,
h2,
p,
ul {
    margin: 0;
    padding: 0;
    list-style: none;
}

.door {
    --navy: #101a45;

    position: relative;
    display: flex;
    overflow: hidden;
    flex-direction: column;
    width: 100%;
    max-width: 480px;
    height: min(780px, calc(100dvh - 130px));
    min-height: 520px;
    margin: 0 auto;
    border-radius: 24px;
    background: var(--navy);
    color: #fff;
}

.top {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 18px 12px 8px;
}

.back {
    display: grid;
    flex: none;
    width: 44px;
    height: 44px;
    color: #fff;
    place-items: center;
}

.title {
    flex: 1;
    min-width: 0;
}

.title h1,
.title p {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.title h1 {
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
}

.title p {
    color: #b9c6e4;
    font-size: 12px;
}

.count {
    flex: none;
    color: #b9c6e4;
    font-size: 16px;
    font-variant-numeric: tabular-nums;
    line-height: 1.1;
    text-align: right;
}

.count strong {
    color: #fff;
    font-size: 24px;
}

.count small {
    display: block;
    font-size: 11px;
}

.bar {
    flex: none;
    height: 4px;
    background: rgb(255 255 255 / 14%);
}

.bar span {
    display: block;
    height: 100%;
    background: #3ddc91;
    transition: width 0.3s;
}

/* Cámara */
.stage {
    position: relative;
    overflow: hidden;
    flex: 1;
    min-height: 0;
    background: #080d26;
}

#qr-reader {
    position: absolute;
    top: 50%;
    left: 0;
    width: 100%;
}

#qr-reader :deep(video) {
    margin: 0 auto;
}

/* La librería dibuja su propio aviso al pausar. */
#qr-reader :deep(div) {
    display: none !important;
}

.frame {
    position: absolute;
    top: 46%;
    left: 50%;
    width: min(70%, 290px);
    border-radius: 28px;
    aspect-ratio: 1;
    box-shadow: 0 0 0 100vmax rgb(8 13 38 / 58%);
    transform: translate(-50%, -50%);
}

.frame i {
    position: absolute;
    width: 52px;
    height: 52px;
    border: solid #fff;
    border-width: 5px 0 0 5px;
    border-radius: 28px 0 0;
    inset: 0 auto auto 0;
}

.frame i:nth-child(2) {
    inset: 0 0 auto auto;
    transform: rotate(90deg);
}

.frame i:nth-child(3) {
    inset: auto 0 0 auto;
    transform: rotate(180deg);
}

.frame i:nth-child(4) {
    inset: auto auto 0 0;
    transform: rotate(270deg);
}

.hint {
    position: absolute;
    right: 0;
    bottom: 22px;
    left: 0;
    font-size: 17px;
    font-weight: 600;
    text-align: center;
}

.camera-off {
    position: absolute;
    display: grid;
    align-content: center;
    gap: 14px;
    padding: 28px;
    font-size: 16px;
    line-height: 1.45;
    text-align: center;
    inset: 0;
    justify-items: center;
}

.camera-off button {
    width: min(100%, 280px);
    min-height: 52px;
    border-radius: 14px;
    font-size: 16px;
    font-weight: 700;
}

.light {
    background: #fff;
    color: var(--navy);
}

.ghost {
    border: 1px solid rgb(255 255 255 / 45%);
    color: #fff;
}

/* Buscador */
.search {
    overflow-y: auto;
    flex: 1;
    min-height: 0;
    padding: 16px;
    background: #f3f6fa;
    color: #1b2440;
    overscroll-behavior: contain;
}

.search form {
    display: flex;
    gap: 8px;
}

/* 16px o más: con menos, el iPhone acerca la pantalla al escribir. */
.search input {
    flex: 1;
    min-width: 0;
    height: 54px;
    padding: 0 16px;
    border: 1px solid #b9c3d3;
    border-radius: 14px;
    background: #fff;
    font-size: 16px;
}

.search input:focus {
    border-color: #409dcd;
    outline: 3px solid #cbe6f5;
}

.search form button {
    display: grid;
    flex: none;
    width: 54px;
    height: 54px;
    border-radius: 14px;
    background: #182962;
    color: #fff;
    place-items: center;
}

.empty {
    padding: 36px 20px;
    color: #55607a;
    font-size: 15px;
    line-height: 1.5;
    text-align: center;
}

.error {
    color: #b3202f;
}

.search ul {
    display: grid;
    gap: 12px;
    margin-top: 16px;
}

.search li {
    display: grid;
    gap: 3px;
    padding: 16px;
    border-radius: 16px;
    background: #fff;
    color: #55607a;
    font-size: 15px;
    overflow-wrap: anywhere;
}

.person {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.person strong {
    color: #1b2440;
    font-size: 18px;
    line-height: 1.3;
}

.person .badge {
    flex: none;
}

.state {
    margin-top: 8px;
    color: #8a5200;
    font-weight: 600;
}

.state.used {
    color: #b3202f;
}

.enter {
    min-height: 52px;
    margin-top: 10px;
    border-radius: 12px;
    background: #0b7a43;
    color: #fff;
    font-size: 16px;
    font-weight: 700;
}

/* Pestañas, al alcance del pulgar */
.modes {
    display: grid;
    flex: none;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    padding: 10px 12px calc(10px + env(safe-area-inset-bottom));
}

.modes button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 54px;
    border-radius: 14px;
    color: #b9c6e4;
    font-size: 16px;
    font-weight: 600;
}

.modes button[aria-pressed='true'] {
    background: #fff;
    color: var(--navy);
}

/* Resultado */
.result {
    position: absolute;
    z-index: 2;
    display: flex;
    overflow-y: auto;
    flex-direction: column;
    padding: 24px 20px calc(20px + env(safe-area-inset-bottom));
    inset: 0;
}

.result.ok {
    background: #0b7a43;
}

.result.bad {
    background: #b3202f;
}

.result.warn {
    background: #8a5200;
}

.verdict {
    display: grid;
    gap: 10px;
    margin: auto 0;
    padding: 16px 0;
    font-size: 18px;
    text-align: center;
    justify-items: center;
    overflow-wrap: anywhere;
}

.verdict h2 {
    font-size: clamp(34px, 11vw, 46px);
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.08;
    text-wrap: balance;
}

.who {
    display: grid;
    gap: 4px;
    width: 100%;
    margin-top: 18px;
    padding-top: 22px;
    border-top: 1px solid rgb(255 255 255 / 35%);
}

.who strong {
    font-size: 26px;
    line-height: 1.2;
}

.next {
    flex: none;
    min-height: 64px;
    border-radius: 18px;
    background: #fff;
    color: #1b2440;
    font-size: 19px;
    font-weight: 800;
}

button {
    cursor: pointer;
    touch-action: manipulation;
}

button:disabled {
    opacity: 0.55;
}

:is(button, a):focus-visible {
    outline: 3px solid #6cc3ee;
    outline-offset: 2px;
}

@media (max-width: 768px) {
    .door {
        position: fixed;
        z-index: 60;
        max-width: none;
        height: 100dvh;
        min-height: 0;
        border-radius: 0;
        inset: 0;
    }

    .top {
        padding-top: calc(10px + env(safe-area-inset-top));
    }
}

/* Teléfono acostado: cabe la cámara completa. */
@media (max-height: 480px) {
    .frame {
        width: auto;
        height: 72%;
    }

    .hint {
        display: none;
    }
}
</style>
