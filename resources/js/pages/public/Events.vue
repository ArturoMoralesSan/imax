<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight, CalendarDays, MapPin } from 'lucide-vue-next';
import { computed } from 'vue';

import EventCountdown from '@/components/public/EventCountdown.vue';
import PublicShell from '@/components/public/PublicShell.vue';
import { priceText } from '@/lib/publicEvent';
import type { PublicEvent } from '@/lib/publicEvent';

const props = defineProps<{ events: PublicEvent[]; ended: PublicEvent[]; eventsUrl: string }>();

/* Sin eventos no hay nada que comprar: se ocultan el botón, los pasos y sus enlaces. */
const links = computed(() => [
    { label: 'Inicio', href: '#inicio' },
    ...(props.events.length
        ? [
              { label: 'Eventos', href: '#eventos' },
              { label: 'Cómo comprar', href: '#pasos' },
          ]
        : []),
    ...(props.ended.length ? [{ label: 'Concluidos', href: '#concluidos' }] : []),
]);
const sections = computed(() => [
    { id: 'eventos', title: 'Próximos eventos', events: props.events },
    ...(props.ended.length ? [{ id: 'concluidos', title: 'Eventos concluidos', events: props.ended }] : []),
]);
const steps = [
    { title: 'Elige tu evento', text: 'Revisa la fecha, el lugar y el precio.' },
    { title: 'Agrega tus datos', text: 'Escribe tu nombre, celular y correo.' },
    { title: 'Paga en línea', text: 'Con Mercado Pago. Tu folio llega a tu correo.' },
];
</script>

<template>
    <Head title="Eventos" />

    <PublicShell :home="eventsUrl" :links="links">
        <section class="ev-hero">
            <div class="ev-hero-copy">
                <h1>Eventos para profesionales dentales</h1>
                <p>{{ events.length ? 'Elige el tuyo, agrega tus datos y paga en línea.' : 'Aquí publicamos nuestros próximos eventos.' }}</p>
                <a v-if="events.length" href="#eventos" class="ev-cta">Ver eventos <ArrowDown :size="20" /></a>
            </div>
            <img src="/img/imax-logo1.png" alt="" class="ev-emblem" />
        </section>

        <ol v-if="events.length" id="pasos" class="ev-steps" aria-label="Cómo comprar tu lugar">
            <li v-for="(s, i) in steps" :key="s.title">
                <span class="ev-num" aria-hidden="true">{{ i + 1 }}</span>
                <div>
                    <h3>{{ s.title }}</h3>
                    <p>{{ s.text }}</p>
                </div>
            </li>
        </ol>

        <main class="ev-main">
            <section v-for="s in sections" :id="s.id" :key="s.id" class="ev-group">
                <h2>{{ s.title }}</h2>
                <ul v-if="s.events.length" class="ev-list">
                    <li v-for="e in s.events" :key="e.id" class="ev-card" :class="{ ended: e.ended }">
                        <Link :href="e.url" class="ev-thumb" tabindex="-1" aria-hidden="true">
                            <img v-if="e.image_url || e.image_mobile_url" :src="e.image_url ?? e.image_mobile_url ?? ''" alt="" />
                            <span v-else class="ev-date"><strong>{{ e.day }}</strong>{{ e.month }}</span>
                        </Link>
                        <div class="ev-body">
                            <h3>{{ e.name }}</h3>
                            <ul class="ev-facts">
                                <li><CalendarDays :size="18" /> <span class="ev-cap">{{ e.date }}, {{ e.time }}</span></li>
                                <li><MapPin :size="18" /> {{ e.location || 'Lugar por definir' }}</li>
                            </ul>
                            <EventCountdown v-if="!e.ended" :to="e.starts_iso" />
                            <div class="ev-foot">
                                <strong>{{ e.closed ?? priceText(e.price) }}</strong>
                                <Link :href="e.url" class="ev-go" :aria-label="`Ver ${e.name}`">{{ e.closed ? 'Ver evento' : 'Comprar lugar' }} <ArrowRight :size="18" /></Link>
                            </div>
                        </div>
                    </li>
                </ul>
                <div v-else class="ev-empty">
                    <CalendarDays :size="44" :stroke-width="1.6" />
                    <strong>Sin eventos disponibles</strong>
                    <p>Estamos preparando los siguientes. Vuelve pronto.</p>
                </div>
            </section>
        </main>
    </PublicShell>
</template>

<style scoped>
h1,
h2,
h3,
p,
ul,
ol {
    margin: 0;
    padding: 0;
    list-style: none;
}

.ev-hero {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
    align-items: center;
    gap: 40px;
    overflow: hidden;
    padding: 44px var(--gutter) 104px;
    background: radial-gradient(circle at 78% 30%, #2577a8, transparent 58%), var(--navy);
    color: #fff;
}

.ev-hero-copy {
    display: grid;
    gap: 18px;
    justify-items: start;
}

h1 {
    max-width: 18ch;
    font-size: clamp(34px, 3.6vw, 50px);
    font-weight: 800;
    letter-spacing: -0.035em;
    line-height: 1;
    text-wrap: balance;
}

.ev-hero-copy p {
    max-width: 36ch;
    font-size: clamp(17px, 1.3vw, 20px);
    line-height: 1.45;
}

.ev-cta {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-height: 52px;
    padding: 0 28px;
    border-radius: 999px;
    background: #fff;
    color: var(--brand);
    font-size: 18px;
    font-weight: 800;
}

.ev-emblem {
    justify-self: center;
    width: min(100%, 440px);
    filter: brightness(0) invert(1);
}

/* Pasos, encimados en la portada */
.ev-steps {
    position: relative;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    margin: -66px var(--gutter) 0;
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 24px 60px rgb(16 26 69 / 16%);
    scroll-margin-top: 110px;
}

.ev-steps li {
    display: flex;
    gap: 18px;
    padding: clamp(22px, 2.6vw, 38px);
}

.ev-steps li + li {
    border-left: 1px solid #dde4ed;
}

.ev-num {
    display: grid;
    flex: none;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--brand);
    color: #fff;
    font-size: 21px;
    font-weight: 800;
    place-items: center;
}

.ev-steps h3 {
    color: var(--brand);
    font-size: 19px;
    font-weight: 800;
}

.ev-steps p {
    color: var(--muted);
}

.ev-main {
    display: grid;
    gap: clamp(56px, 6vw, 96px);
    padding: clamp(64px, 7vw, 112px) var(--gutter);
}

.ev-group {
    display: grid;
    gap: 36px;
    min-width: 0;
    scroll-margin-top: 120px;
}

/* Concluidos: el cartel sin color los distingue de los que siguen a la venta. */
.ev-card.ended .ev-thumb {
    filter: grayscale(1);
}

.ended .ev-go {
    background: #fff;
}

h2 {
    color: var(--brand);
    font-size: clamp(34px, 4vw, 60px);
    font-weight: 800;
    letter-spacing: -0.03em;
    line-height: 1.05;
}

.ev-empty strong {
    color: var(--brand);
    font-size: 26px;
    font-weight: 800;
    line-height: 1.2;
}

.ev-empty svg {
    color: #2f86b8;
}

.ev-empty {
    display: grid;
    gap: 10px;
    justify-items: center;
    padding: 56px 24px;
    border-radius: 24px;
    background: var(--mist);
    font-size: 20px;
    text-align: center;
}

.ev-list {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}

/* La información va encima del cartel, sobre un degradado que la hace legible. */
.ev-card {
    position: relative;
    display: flex;
    align-items: flex-end;
    /* Crece si un nombre muy largo lo necesita. */
    min-height: 450px;
    overflow: hidden;
    border-radius: 24px;
    background: var(--navy);
    color: #fff;
    isolation: isolate;
}

.ev-thumb {
    position: absolute;
    z-index: -1;
    background: radial-gradient(circle at 80% 15%, #2f86b8, transparent 60%), var(--brand);
    inset: 0;
}

.ev-thumb::after {
    position: absolute;
    background: linear-gradient(transparent 22%, rgb(16 26 69 / 90%) 52%, var(--navy) 72%);
    content: '';
    inset: 0;
}

.ev-thumb img {
    /* Completo a lo ancho: lo que sobra de alto queda bajo la información. */
    width: 100%;
    height: auto;
    transition: transform 0.5s ease;
}

.ev-card:hover .ev-thumb img {
    transform: scale(1.03);
}

.ev-date {
    position: absolute;
    top: 24px;
    left: 24px;
    font-size: 24px;
    font-weight: 600;
    line-height: 1;
}

.ev-date strong {
    display: block;
    font-size: 84px;
    font-weight: 800;
    letter-spacing: -0.05em;
}

.ev-body {
    display: grid;
    gap: 12px;
    width: 100%;
    min-width: 0;
    padding: 22px;
}

.ev-body :deep(.ev-count strong) {
    font-size: 24px;
}

.ev-body :deep(.ev-count span) {
    min-width: 54px;
    padding: 0 12px;
    font-size: 13px;
}

.ev-body h3 {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.15;
    overflow-wrap: anywhere;
    text-wrap: balance;
}

.ev-facts {
    display: grid;
    gap: 2px;
    font-size: 15px;
}

.ev-facts li {
    display: flex;
    gap: 10px;
}

.ev-facts svg {
    flex: none;
    margin-top: 3px;
    color: var(--sky);
}

.ev-cap {
    display: block;
}

.ev-cap::first-letter {
    text-transform: uppercase;
}

.ev-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px 24px;
    width: 100%;
    padding-top: 14px;
    border-top: 1px solid rgb(255 255 255 / 22%);
}

.ev-foot > strong {
    font-size: 23px;
    font-weight: 800;
    line-height: 1.2;
}

.ev-go {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    min-height: 46px;
    padding: 0 22px;
    border-radius: 999px;
    background: var(--sky);
    color: var(--navy);
    font-size: 16px;
    font-weight: 800;
}

.ev-go:hover,
.ev-cta:hover {
    background: #d9f0fc;
}

.ev-go:focus-visible,
.ev-cta:focus-visible {
    outline: 3px solid #fff;
    outline-offset: 4px;
}

@media (max-width: 960px) {
    .ev-hero {
        grid-template-columns: minmax(0, 1fr);
        padding-top: 36px;
        padding-bottom: 98px;
    }

    /* El logotipo ya está justo arriba, en el encabezado. */
    .ev-emblem {
        display: none;
    }

    .ev-steps {
        grid-template-columns: minmax(0, 1fr);
    }

    .ev-steps li + li {
        border-top: 1px solid #dde4ed;
        border-left: 0;
    }
}

@media (max-width: 1100px) {
    .ev-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 760px) {
    .ev-list {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (prefers-reduced-motion: reduce) {
    .ev-thumb img {
        transition: none;
    }
}
</style>
