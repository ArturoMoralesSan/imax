<script setup lang="ts">
import { router, usePage, usePoll } from '@inertiajs/vue3';
import { onClickOutside } from '@vueuse/core';
import { Bell, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

import { reviewDeletion } from '@/lib/confirm';
import { dateTime, requestStatus } from '@/lib/format';
import admin from '@/routes/admin';

type NotificationItem = {
    id: string;
    type: string;
    data: Record<string, any>;
    read_at: string | null;
    created_at: string;
};

type Summary = { unread: number; canApprove: boolean; items: NotificationItem[] };

const page = usePage();
const summary = computed(() => page.props.notifications as Summary | null);
const unread = computed(() => summary.value?.unread ?? 0);
const items = computed(() => summary.value?.items ?? []);

const open = ref(false);
const root = ref<HTMLElement | null>(null);
onClickOutside(root, () => (open.value = false));

// Revisa nuevas notificaciones cada 30 s sin recargar la página.
usePoll(30000, { only: ['notifications'] }, { keepAlive: true });

// Aviso emergente cuando llegan nuevas.
const seen = new Set(items.value.map((n) => n.id));
watch(items, (list) => {
    list.filter((n) => !seen.has(n.id) && !n.read_at).forEach((n) => toast.warning(n.data.title, { description: n.data.message }));
    list.forEach((n) => seen.add(n.id));
});

const canReview = (n: NotificationItem) => n.data.request_status === 'pendiente' && summary.value?.canApprove;

const go = (n: NotificationItem) => {
    open.value = false;
    router.post(admin.notifications.read(n.id).url, { go: 1 });
};

const readAll = () => router.post(admin.notifications.readAll().url, {}, { preserveScroll: true, preserveState: true });

const review = (n: NotificationItem, action: 'approve' | 'reject') => {
    open.value = false;
    const id = n.data.request_id;

    return reviewDeletion(
        { approve: admin.deleteRequests.approve(id).url, reject: admin.deleteRequests.reject(id).url },
        action,
        { type: n.data.type, name: n.data.name, reason: n.data.reason },
    );
};
</script>

<template>
    <div v-if="summary" ref="root" class="relative">
        <button
            type="button"
            class="relative flex h-9 w-9 items-center justify-center rounded-[10px] hover:bg-sidebar-accent"
            :aria-label="`Notificaciones (${unread} sin leer)`"
            @click="open = !open"
        >
            <Bell class="h-5 w-5" />
            <span
                v-if="unread"
                class="absolute -top-0.5 -right-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-semibold text-white"
            >
                {{ unread > 99 ? '99+' : unread }}
            </span>
        </button>

        <div
            v-if="open"
            class="absolute right-0 z-50 mt-2 w-[380px] max-w-[calc(100vw-2rem)] overflow-hidden rounded-[12px] border bg-popover text-popover-foreground shadow-lg"
        >
            <div class="flex items-center justify-between border-b px-4 py-3">
                <span class="font-semibold">Notificaciones</span>
                <button v-if="unread" type="button" class="text-xs text-primary hover:underline" @click="readAll">Marcar todas como leídas</button>
            </div>

            <div class="max-h-[420px] overflow-y-auto">
                <p v-if="!items.length" class="px-4 py-8 text-center text-sm text-muted-foreground">No tienes notificaciones.</p>

                <div
                    v-for="n in items"
                    :key="n.id"
                    class="flex gap-3 border-b px-4 py-3 last:border-b-0"
                    :class="n.read_at ? 'opacity-70' : 'bg-amber-50/60 dark:bg-amber-950/20'"
                >
                    <Trash2 class="mt-0.5 h-5 w-5 shrink-0 text-red-600" />

                    <div class="min-w-0 flex-1">
                        <button type="button" class="block w-full text-left" @click="go(n)">
                            <span class="block text-sm font-semibold">{{ n.data.title }}</span>
                            <span class="block text-sm">{{ n.data.message }}</span>
                            <span v-if="n.data.reason" class="block truncate text-xs text-muted-foreground">Motivo: {{ n.data.reason }}</span>
                            <span class="mt-1 block text-xs text-muted-foreground">{{ dateTime(n.created_at) }}</span>
                        </button>

                        <div v-if="canReview(n)" class="mt-2 flex gap-2">
                            <button type="button" class="rounded-[8px] bg-emerald-600 px-3 py-1 text-xs font-medium text-white hover:bg-emerald-700" @click="review(n, 'approve')">
                                Autorizar
                            </button>
                            <button type="button" class="rounded-[8px] bg-red-600 px-3 py-1 text-xs font-medium text-white hover:bg-red-700" @click="review(n, 'reject')">
                                Rechazar
                            </button>
                        </div>
                        <span
                            v-else-if="requestStatus[n.data.request_status]"
                            class="mt-1 inline-block text-xs font-medium text-muted-foreground"
                        >
                            {{ requestStatus[n.data.request_status].label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
