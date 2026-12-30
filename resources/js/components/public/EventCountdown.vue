<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/** Tiempo que falta para el evento. `to` trae la zona horaria, así que vale desde cualquier lugar. */
const props = defineProps<{ to: string }>();

const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 1000)));
onBeforeUnmount(() => clearInterval(timer));

const seconds = computed(() => Math.floor((new Date(props.to).getTime() - now.value) / 1000));
const parts = computed(() => [
    { label: 'días', value: Math.floor(seconds.value / 86400) },
    { label: 'horas', value: Math.floor((seconds.value % 86400) / 3600) },
    { label: 'min', value: Math.floor((seconds.value % 3600) / 60) },
    { label: 'seg', value: seconds.value % 60 },
]);
</script>

<template>
    <div v-if="seconds > 0" class="ev-count" role="timer" aria-live="off" aria-label="Tiempo que falta para el evento">
        <span v-for="p in parts" :key="p.label"><strong>{{ String(p.value).padStart(2, '0') }}</strong>{{ p.label }}</span>
    </div>
    <p v-else class="ev-now">El evento ya comenzó</p>
</template>

<style scoped>
.ev-count {
    display: flex;
}

.ev-count span {
    min-width: 62px;
    padding: 0 14px;
    border-left: 2px solid var(--sky);
    font-size: 14px;
    line-height: 1.2;
}

.ev-count strong {
    display: block;
    font-size: 34px;
    font-variant-numeric: tabular-nums;
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.1;
}

.ev-now {
    margin: 0;
    font-weight: 700;
}
</style>
