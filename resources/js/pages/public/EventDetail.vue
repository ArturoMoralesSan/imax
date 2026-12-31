<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowDown, CalendarDays, Check, Clock3, Lock, MapPin, UsersRound } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import EventCountdown from '@/components/public/EventCountdown.vue';
import PublicShell from '@/components/public/PublicShell.vue';
import { priceText } from '@/lib/publicEvent';
import type { PublicEvent, PublicPartner, PublicPhase } from '@/lib/publicEvent';

const props = defineProps<{ event: PublicEvent; partners: PublicPartner[]; profiles: Record<string, string>; eventsUrl: string }>();

const phaseState: Record<PublicPhase['state'], string> = { past: 'Terminó', current: 'Vigente', upcoming: 'Próximamente' };
const art = computed(() => props.event.image_url ?? props.event.image_mobile_url);
const currentPhase = computed(() => props.event.phases.find((p) => p.state === 'current') ?? null);
const links = computed(() => [
    { label: 'Todos los eventos', href: props.eventsUrl },
    ...(props.event.description ? [{ label: 'El evento', href: '#evento' }] : []),
    ...(props.event.phases.length && !props.event.ended ? [{ label: 'Precios', href: '#precios' }] : []),
    ...(props.partners.length ? [{ label: 'Partners', href: '#partners' }] : []),
    ...(props.event.ended ? [] : [{ label: 'Comprar', href: '#comprar' }]),
]);
const summary = computed(() => [
    { icon: CalendarDays, label: 'Fecha', value: props.event.date },
    { icon: Clock3, label: 'Horario', value: props.event.time },
    { icon: MapPin, label: 'Lugar', value: props.event.location || 'Por definir' },
    ...(props.event.available !== null && !props.event.ended ? [{ icon: UsersRound, label: 'Disponibles', value: props.event.available === 1 ? '1 lugar' : `${props.event.available} lugares` }] : []),
]);

const formBox = ref<HTMLFormElement | null>(null);
const goToForm = () => {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    formBox.value?.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' });
    formBox.value?.querySelector('input')?.focus({ preventScroll: true });
};

const form = useForm({ name: '', phone: '', email: '', profile: '' });
const saleError = computed(() => {
    const errors = form.errors as Record<string, string>;

    return errors.sale ?? errors.price;
});
const submit = () => form.transform((data) => ({ ...data, price: props.event.price })).post(props.event.action, { preserveScroll: true, preserveState: true });
</script>

<template>
    <Head :title="event.name" />

    <PublicShell :home="eventsUrl" :links="links">
        <section class="ev-hero" :class="{ plain: !art }">
            <!-- El propio cartel, desenfocado, pinta el fondo de cada evento. -->
            <img v-if="art" :src="art" alt="" class="ev-backdrop" />

            <div class="ev-pitch">
                <h1>{{ event.name }}</h1>
                <EventCountdown v-if="!event.ended" :to="event.starts_iso" />
                <p v-if="event.closed" class="ev-closed">{{ event.closed }}</p>
                <div v-else class="ev-offer">
                    <button type="button" class="ev-cta" @click="goToForm">Comprar mi lugar <ArrowDown :size="20" /></button>
                    <p class="ev-price">
                        <strong>{{ priceText(event.price) }}</strong>
                        <span v-if="currentPhase">{{ currentPhase.name }}{{ currentPhase.ends_at ? `, hasta el ${currentPhase.ends_at}` : '' }}</span>
                    </p>
                </div>
            </div>
            <picture v-if="art" class="ev-poster">
                <source v-if="event.image_mobile_url" media="(max-width: 960px)" :srcset="event.image_mobile_url" />
                <img :src="art" :alt="`Cartel de ${event.name}`" />
            </picture>
        </section>

        <dl class="ev-summary">
            <div v-for="s in summary" :key="s.label">
                <component :is="s.icon" :size="30" :stroke-width="1.7" />
                <div>
                    <dt>{{ s.label }}</dt>
                    <dd>{{ s.value }}</dd>
                </div>
            </div>
        </dl>

        <main>
            <section v-if="event.description" id="evento" class="ev-section ev-about">
                <h2>Sobre el evento</h2>
                <p>{{ event.description }}</p>
            </section>

            <section v-if="event.phases.length && !event.ended" id="precios" class="ev-section">
                <h2>Precios</h2>
                <ul class="ev-phases">
                    <li v-for="p in event.phases" :key="p.id" :class="p.state">
                        <span class="ev-state">{{ phaseState[p.state] }}</span>
                        <h3>{{ p.name }}</h3>
                        <strong>{{ priceText(p.price) }}</strong>
                        <span>{{ p.ends_at ? `Del ${p.starts_at} al ${p.ends_at}` : `Desde el ${p.starts_at}` }}</span>
                    </li>
                </ul>
            </section>

            <section v-if="partners.length" id="partners" class="ev-section">
                <h2>Partners</h2>
                <ul class="ev-partners">
                    <li v-for="p in partners" :key="p.id">
                        <component :is="p.url ? 'a' : 'div'" v-bind="p.url ? { href: p.url, target: '_blank', rel: 'noopener' } : {}">
                            <img :src="p.logo_url" :alt="p.name" loading="lazy" />
                        </component>
                    </li>
                </ul>
            </section>

            <section v-if="!event.ended" id="comprar" class="ev-section ev-join">
                <h2>Compra tu lugar</h2>
                <p v-if="!event.closed" class="ev-chosen"><Check :size="20" /> Ya elegiste tu evento. Faltan tus datos y {{ event.price ? 'el pago' : 'confirmar' }}.</p>

                <p v-if="event.closed" class="ev-form ev-off">{{ event.closed }}</p>
                <form v-else ref="formBox" class="ev-form" novalidate @submit.prevent="submit">
                    <div class="ev-step">
                        <h3><span class="ev-num" aria-hidden="true">2</span> Agrega tus datos</h3>
                        <label>
                            Nombre completo
                            <input v-model="form.name" type="text" maxlength="255" autocomplete="name" :aria-invalid="!!form.errors.name" />
                            <small v-if="form.errors.name" class="ev-error" role="alert">{{ form.errors.name }}</small>
                        </label>
                        <div class="ev-pair">
                            <label>
                                Celular
                                <input v-model="form.phone" type="tel" maxlength="20" autocomplete="tel" :aria-invalid="!!form.errors.phone" />
                                <small v-if="form.errors.phone" class="ev-error" role="alert">{{ form.errors.phone }}</small>
                            </label>
                            <label>
                                Correo
                                <input v-model="form.email" type="email" maxlength="255" autocomplete="email" :aria-invalid="!!form.errors.email" />
                                <small v-if="form.errors.email" class="ev-error" role="alert">{{ form.errors.email }}</small>
                            </label>
                        </div>
                        <fieldset>
                            <legend>¿Cuál te describe mejor?</legend>
                            <div class="ev-profiles">
                                <label v-for="(label, key) in profiles" :key="key">
                                    <input v-model="form.profile" type="radio" name="profile" :value="key" />
                                    {{ label }}
                                </label>
                            </div>
                            <small v-if="form.errors.profile" class="ev-error" role="alert">{{ form.errors.profile }}</small>
                        </fieldset>
                    </div>
                    <div class="ev-step ev-total">
                        <h3><span class="ev-num" aria-hidden="true">3</span> {{ event.price ? 'Paga en línea' : 'Confirma tu lugar' }}</h3>
                        <dl>
                            <div><dt>Evento</dt><dd>{{ event.name }}</dd></div>
                            <div><dt>Fecha</dt><dd class="ev-when">{{ event.date }}</dd></div>
                            <div v-if="currentPhase"><dt>Precio</dt><dd>{{ currentPhase.name }}</dd></div>
                            <div class="ev-sum"><dt>Total</dt><dd>{{ priceText(event.price) }}</dd></div>
                        </dl>
                        <p v-if="saleError" class="ev-error" role="alert">{{ saleError }}</p>
                        <button type="submit" class="ev-pay" :class="{ mp: event.price }" :disabled="form.processing || !event.payable">
                            {{ form.processing ? 'Un momento…' : event.price ? `Pagar ${priceText(event.price)} con Mercado Pago` : 'Confirmar mi lugar' }}
                        </button>
                        <p v-if="!event.payable" class="ev-note">El pago en línea estará disponible muy pronto.</p>
                        <p v-else-if="event.price" class="ev-note"><Lock :size="14" /> Pagas en el sitio de Mercado Pago. Apartamos tu lugar 30 minutos.</p>
                    </div>
                </form>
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
dl,
dd {
    margin: 0;
    padding: 0;
    list-style: none;
}

.ev-hero {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
    align-items: center;
    gap: clamp(32px, 5vw, 96px);
    overflow: hidden;
    padding: 36px var(--gutter) 92px;
    background: var(--navy);
    color: #fff;
    isolation: isolate;
}

.ev-hero.plain {
    grid-template-columns: minmax(0, 1fr);
    background: radial-gradient(circle at 85% 10%, #2f86b8, transparent 55%), var(--navy);
}

.ev-backdrop {
    position: absolute;
    z-index: -2;
    inset: -80px;
    width: calc(100% + 160px);
    max-width: none;
    height: calc(100% + 160px);
    filter: blur(48px) saturate(1.35);
    object-fit: cover;
}

/* Asegura que el texto se lea con cualquier cartel, claro u oscuro. */
.ev-hero:not(.plain)::after {
    position: absolute;
    z-index: -1;
    background: linear-gradient(90deg, rgb(12 16 48 / 82%), rgb(12 16 48 / 58%) 60%, rgb(12 16 48 / 35%));
    content: '';
    inset: 0;
}

.ev-pitch {
    display: grid;
    gap: 22px;
    justify-items: start;
    min-width: 0;
}

h1 {
    max-width: 20ch;
    font-size: clamp(32px, 3.4vw, 50px);
    font-weight: 800;
    letter-spacing: -0.035em;
    line-height: 1.02;
    overflow-wrap: break-word;
    text-wrap: balance;
}

.ev-poster {
    display: flex;
    justify-content: flex-end;
}

.ev-poster img {
    width: auto;
    max-width: 100%;
    max-height: 380px;
    border-radius: 20px;
    box-shadow: 0 32px 80px rgb(5 7 30 / 55%);
}

.ev-offer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 18px 28px;
}

.ev-cta {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 52px;
    padding: 0 28px;
    border-radius: 999px;
    background: #fff;
    color: var(--brand);
    font-size: 18px;
    font-weight: 800;
    cursor: pointer;
}

.ev-cta:hover {
    background: #d9f0fc;
}

.ev-price strong {
    display: block;
    font-size: 30px;
    font-weight: 800;
    line-height: 1.15;
}

.ev-price span {
    font-size: 15px;
}

.ev-closed {
    padding: 16px 24px;
    border-radius: 14px;
    background: #fff;
    color: var(--brand);
    font-size: 18px;
    font-weight: 700;
}

/* Resumen, encimado en la portada */
.ev-summary {
    position: relative;
    display: flex;
    margin: -60px var(--gutter) 0;
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 24px 60px rgb(16 26 69 / 16%);
}

.ev-summary > div {
    display: flex;
    flex: 1 1 0;
    align-items: center;
    gap: 16px;
    min-width: 0;
    padding: 30px clamp(18px, 2vw, 32px);
}

.ev-summary > div + div {
    border-left: 1px solid #dde4ed;
}

.ev-summary svg {
    flex: none;
    color: #2f86b8;
}

.ev-summary dt {
    color: var(--muted);
    font-size: 15px;
}

.ev-summary dd {
    color: var(--brand);
    font-size: 18px;
    font-weight: 800;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.ev-summary dd::first-letter {
    text-transform: uppercase;
}

.ev-section {
    display: grid;
    gap: 32px;
    padding: clamp(56px, 6vw, 100px) var(--gutter);
    scroll-margin-top: 60px;
}

h2 {
    color: var(--brand);
    font-size: clamp(32px, 3.6vw, 54px);
    font-weight: 800;
    letter-spacing: -0.03em;
    line-height: 1.05;
}

.ev-about {
    gap: 20px;
}

.ev-about p {
    color: #3b4562;
    font-size: clamp(18px, 1.5vw, 22px);
    line-height: 1.6;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

:is(#precios, #partners) {
    padding-top: 0;
}

:is(#precios, #partners):first-child {
    padding-top: clamp(56px, 6vw, 100px);
}

.ev-phases {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
    gap: 20px;
}

.ev-phases li {
    display: grid;
    gap: 6px;
    align-content: start;
    padding: 30px;
    border-radius: 22px;
    background: var(--mist);
}

.ev-phases li.current {
    background: var(--brand);
    color: #fff;
}

.ev-phases li.past {
    background: #f1f3f7;
    color: #5d667c;
}

.ev-phases h3 {
    font-size: 22px;
    font-weight: 700;
}

.ev-phases strong {
    font-size: 44px;
    font-weight: 800;
    letter-spacing: -0.03em;
    line-height: 1.15;
}

.ev-phases .past strong {
    text-decoration: line-through;
}

.current .ev-state {
    color: var(--sky);
    font-weight: 700;
}

.ev-partners {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 200px), 1fr));
    gap: 20px;
}

.ev-partners li > * {
    display: grid;
    height: 130px;
    padding: 22px;
    border: 1px solid #dde4ed;
    border-radius: 22px;
    background: #fff;
    place-items: center;
}

.ev-partners a:hover {
    border-color: #409dcd;
}

.ev-partners img {
    width: 100%;
    height: 100%;
    min-height: 0;
    object-fit: contain;
}

/* Compra */
.ev-join {
    background: radial-gradient(circle at 0% 100%, #2577a8, transparent 55%), var(--navy);
}

.ev-join h2 {
    color: #fff;
}

.ev-form {
    display: grid;
    gap: 20px;
    min-width: 0;
    padding: clamp(24px, 3.2vw, 48px);
    border-radius: 24px;
    background: #fff;
}

form.ev-form {
    grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr);
    gap: clamp(28px, 3.5vw, 48px);
}

.ev-chosen {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-top: -16px;
    color: #fff;
    font-size: 18px;
}

.ev-chosen svg {
    flex: none;
    margin-top: 4px;
    color: var(--sky);
}

.ev-step {
    display: grid;
    gap: 20px;
    align-content: start;
    min-width: 0;
}

.ev-step h3 {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--brand);
    font-size: 21px;
    font-weight: 800;
}

.ev-num {
    display: grid;
    flex: none;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: var(--brand);
    color: #fff;
    font-size: 17px;
    place-items: center;
}

.ev-total {
    padding: clamp(20px, 2vw, 28px);
    border-radius: 18px;
    background: var(--mist);
}

.ev-total dl {
    display: grid;
    gap: 12px;
}

.ev-total dt {
    color: var(--muted);
    font-size: 14px;
}

.ev-total dd {
    font-weight: 700;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

.ev-when::first-letter {
    text-transform: uppercase;
}

.ev-sum {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 16px;
    padding-top: 12px;
    border-top: 1px solid #c3d6e4;
}

.ev-sum dd {
    color: var(--brand);
    font-size: 30px;
    font-weight: 800;
}

.ev-off {
    color: var(--brand);
    font-size: 24px;
    font-weight: 800;
}

.ev-pair {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
    align-items: start;
    gap: 20px;
}

label {
    display: grid;
    gap: 6px;
    font-size: 15px;
    font-weight: 600;
}

input {
    width: 100%;
    height: 54px;
    padding: 0 16px;
    border: 1px solid #b9c3d3;
    border-radius: 12px;
    background: #fff;
    font-size: 17px;
    font-weight: 400;
}

input:focus {
    border-color: #409dcd;
    outline: 3px solid #cbe6f5;
}

input[aria-invalid='true'] {
    border-color: #c62f3e;
}

fieldset {
    min-width: 0;
}

legend {
    margin-bottom: 8px;
    font-size: 15px;
    font-weight: 600;
}

.ev-profiles {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
    gap: 10px 20px;
}

.ev-profiles label {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 52px;
    padding: 8px 16px;
    border: 1px solid #b9c3d3;
    border-radius: 12px;
    font-size: 16px;
    cursor: pointer;
}

.ev-profiles label:has(:checked) {
    border-color: var(--brand);
    background: var(--mist);
    box-shadow: inset 0 0 0 1px var(--brand);
}

.ev-profiles label:has(:focus-visible) {
    outline: 3px solid #cbe6f5;
}

.ev-profiles input {
    flex: none;
    width: 18px;
    height: 18px;
    padding: 0;
    accent-color: var(--brand);
    outline: none;
}

.ev-error {
    color: #b3202f;
    font-size: 14px;
    font-weight: 400;
}

.ev-pay {
    min-height: 60px;
    padding: 8px 20px;
    border-radius: 999px;
    background: var(--brand);
    color: #fff;
    font-size: 18px;
    font-weight: 800;
    cursor: pointer;
}

.ev-pay.mp {
    background: #0077b8;
}

.ev-pay:not(:disabled):hover {
    filter: brightness(0.88);
}

.ev-pay:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.ev-note {
    color: var(--muted);
    font-size: 14px;
}

.ev-note svg {
    display: inline;
    vertical-align: -2px;
}

:is(.ev-cta, .ev-pay, .ev-partners a):focus-visible {
    outline: 3px solid #409dcd;
    outline-offset: 4px;
}

@media (max-width: 960px) {
    form.ev-form {
        grid-template-columns: minmax(0, 1fr);
    }

    .ev-hero {
        grid-template-columns: minmax(0, 1fr);
    }

    .ev-hero {
        padding-top: 24px;
        padding-bottom: 96px;
    }

    .ev-hero:not(.plain)::after {
        background: rgb(12 16 48 / 66%);
    }

    .ev-poster {
        justify-content: center;
        order: -1;
    }

    .ev-poster img {
        max-height: 460px;
    }

    .ev-cta,
    .ev-offer {
        width: 100%;
    }

    .ev-summary {
        display: grid;
        padding: 8px 0;
    }

    .ev-summary > div {
        padding: 16px 24px;
    }

    .ev-summary > div + div {
        border-top: 1px solid #dde4ed;
        border-left: 0;
    }
}
</style>
