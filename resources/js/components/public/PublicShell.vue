<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

/** Encabezado, pie y colores de las páginas públicas de eventos. */
defineProps<{ home: string; links: { label: string; href: string }[] }>();
</script>

<template>
    <div id="inicio" class="ev-shell">
        <header class="ev-header">
            <Link :href="home" class="ev-logo"><img src="/img/imax-logo1.png" alt="IMAX, ir a los eventos" /></Link>
            <nav aria-label="Secciones">
                <a v-for="l in links" :key="l.href" :href="l.href">{{ l.label }}</a>
            </nav>
            <a href="/login" class="ev-access">Acceso personal</a>
        </header>

        <slot />

        <footer class="ev-footer">
            <img src="/img/imax-logo1.png" alt="IMAX" />
            <nav aria-label="Pie de página">
                <a v-for="l in links" :key="l.href" :href="l.href">{{ l.label }}</a>
            </nav>
            <span>© {{ new Date().getFullYear() }} IMAX Durango</span>
        </footer>
    </div>
</template>

<style scoped>
.ev-shell {
    --navy: #101a45;
    --brand: #182962;
    --blue: #17618a;
    --sky: #6cc3ee;
    --mist: #eaf4fb;
    --muted: #4b5672;
    /* Contenedor de 1200px: el fondo de cada sección va a todo lo ancho y su contenido se centra con este margen. */
    --gutter: max(clamp(20px, 5vw, 48px), calc((100vw - 1200px) / 2));

    min-height: 100vh;
    background: #fff;
    color: #1b2440;
    font-size: 16px;
    line-height: 1.55;
}

.ev-header {
    position: sticky;
    z-index: 20;
    top: 0;
    display: flex;
    align-items: center;
    gap: clamp(20px, 4vw, 64px);
    height: 84px;
    padding: 0 var(--gutter);
    background: #fff;
    box-shadow: 0 1px 0 #dde4ed;
}

.ev-logo img {
    width: auto;
    height: 52px;
    max-width: none;
}

nav {
    display: flex;
    gap: clamp(18px, 2.4vw, 38px);
}

.ev-header nav {
    margin-right: auto;
}

.ev-header nav a {
    color: var(--brand);
    font-weight: 600;
}

nav a:hover {
    text-decoration: underline;
    text-decoration-color: var(--sky);
    text-decoration-thickness: 3px;
    text-underline-offset: 8px;
}

.ev-access {
    padding: 10px 20px;
    border: 2px solid var(--brand);
    border-radius: 999px;
    color: var(--brand);
    font-size: 15px;
    font-weight: 700;
    white-space: nowrap;
}

.ev-access:hover {
    background: var(--brand);
    color: #fff;
}

a:focus-visible {
    outline: 3px solid #409dcd;
    outline-offset: 4px;
}

.ev-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 20px 40px;
    padding: 40px var(--gutter);
    background: var(--navy);
    color: #cdd6f2;
    font-size: 15px;
}

.ev-footer img {
    width: auto;
    height: 46px;
    filter: brightness(0) invert(1);
}

@media (max-width: 760px) {
    .ev-header {
        height: 68px;
        justify-content: space-between;
    }

    .ev-header nav {
        display: none;
    }

    .ev-logo img {
        height: 42px;
    }

    .ev-access {
        padding: 8px 15px;
        font-size: 14px;
    }
}
</style>
