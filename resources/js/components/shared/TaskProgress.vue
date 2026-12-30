<script setup lang="ts">
import { computed } from 'vue';

/** Barra de avance: terminadas (u ocupados) del total. */
const props = defineProps<{ done: number; total: number; label?: string }>();

const percent = computed(() => (props.total ? Math.min(100, Math.floor((props.done / props.total) * 100)) : 0));
</script>

<template>
    <div class="progress" :class="{ complete: total > 0 && done >= total }">
        <div class="progress-text">
            <span>{{ done }} de {{ total }}</span>
            <strong>{{ percent }}%</strong>
        </div>
        <div class="progress-track" role="progressbar" :aria-label="label ?? 'Avance del checklist'" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="percent">
            <span :style="{ width: `${percent}%` }" />
        </div>
    </div>
</template>

<style scoped>
.progress {
    min-width: 120px;
}

.progress-text {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
    color: var(--sc-page-text-secondary);
    font-size: 11px;
    font-variant-numeric: tabular-nums;
}

.progress-text strong {
    color: var(--sc-page-text);
}

.progress-track {
    height: 8px;
    border-radius: 99px;
    background: #e8eef4;
    overflow: hidden;
}

.progress-track span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--sc-page-blue);
    transition: width 0.3s ease;
}

.complete .progress-track span {
    background: var(--sc-page-green);
}
</style>
