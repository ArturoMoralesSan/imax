<script setup lang="ts">
import { FileText } from 'lucide-vue-next';
import type { Component } from 'vue';
import { computed, ref } from 'vue';

import EmptyState from '@/components/shared/EmptyState.vue';

type Row = { id: number | string; name: string; value: number; label: string; sub?: string; pdf?: string };

/** Ranking con barra proporcional y, si aplica, el PDF de cada renglón. */
const props = withDefaults(defineProps<{ rows: Row[]; icon: Component; empty: string; limit?: number }>(), { limit: 8 });

const all = ref(false);
const max = computed(() => Math.max(...props.rows.map((r) => r.value), 0));
const visible = computed(() => (all.value ? props.rows : props.rows.slice(0, props.limit)));
</script>

<template>
    <ol class="rank products">
        <li v-for="(r, i) in visible" :key="r.id">
            <span class="rank-pos">{{ i + 1 }}</span>
            <div class="rank-main">
                <div class="rank-row">
                    <span class="rank-name"><strong>{{ r.name }}</strong></span>
                    <span class="rank-amount">{{ r.label }}</span>
                </div>
                <div class="bar thin"><span :style="{ width: (max ? (r.value / max) * 100 : 0) + '%' }" /></div>
                <div v-if="r.sub" class="rank-meta"><span>{{ r.sub }}</span></div>
            </div>
            <a v-if="r.pdf" :href="r.pdf" target="_blank" class="rank-pdf" :title="`PDF de ${r.name}`" :aria-label="`PDF de ${r.name}`"><FileText :size="16" /></a>
        </li>
        <li v-if="!rows.length" class="rank-empty"><EmptyState :icon="icon" small :text="empty" /></li>
    </ol>
    <button v-if="rows.length > limit" type="button" class="dash-more" @click="all = !all">{{ all ? 'Ver menos' : `Ver los ${rows.length}` }}</button>
</template>
