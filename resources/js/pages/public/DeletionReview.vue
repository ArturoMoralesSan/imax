<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CircleCheck, CircleX } from 'lucide-vue-next';

import { money, requestStatus } from '@/lib/format';

defineProps<{
    deletion: {
        record_id: number;
        name: string;
        branch: string;
        type: string;
        value: string | number;
        reason: string | null;
        status: string;
        deleted_by: string | null;
    };
}>();
</script>

<template>
    <Head title="Solicitud de eliminación" />

    <main class="review">
        <div class="review-card">
            <img src="/img/imax-logo1.png" alt="IMAX Durango" />
            <h1>Solicitud de eliminación</h1>

            <dl>
                <dt>Registro</dt>
                <dd class="cap">{{ deletion.type }} #{{ deletion.record_id }}</dd>
                <dt>Nombre</dt>
                <dd>{{ deletion.name }}</dd>
                <dt>Sucursal</dt>
                <dd>{{ deletion.branch }}</dd>
                <dt>Valor</dt>
                <dd>{{ money(deletion.value) }}</dd>
                <dt>Solicitó</dt>
                <dd>{{ deletion.deleted_by || '—' }}</dd>
                <dt>Motivo</dt>
                <dd>{{ deletion.reason || '—' }}</dd>
            </dl>

            <p class="done" :class="deletion.status">
                <component :is="deletion.status === 'aprobado' ? CircleCheck : CircleX" :size="18" />
                {{ deletion.status === 'aprobado' ? 'El registro fue eliminado.' : `Solicitud ${requestStatus[deletion.status]?.label.toLowerCase() ?? deletion.status}.` }}
            </p>
        </div>
    </main>
</template>

<style scoped>
.review {
    display: flex;
    min-height: 100svh;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    background: #f4f6fa;
}

.review-card {
    width: 100%;
    max-width: 460px;
    padding: 34px 30px;
    border-radius: 20px;
    background: #fff;
    box-shadow: 0 24px 56px -16px rgba(35, 45, 92, 0.24);
    text-align: center;
}

.review-card img {
    width: 130px;
    margin: 0 auto 18px;
}

h1 {
    margin: 0 0 20px;
    color: #232d5c;
    font-size: 21px;
    font-weight: 700;
}

dl {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 10px 18px;
    margin: 0 0 24px;
    padding: 18px;
    border-radius: 12px;
    background: #f7f9fc;
    font-size: 14px;
    text-align: left;
}

dt {
    color: #667085;
}

dd {
    margin: 0;
    color: #232d5c;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.cap {
    text-transform: capitalize;
}

.done {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin: 0;
    color: #667085;
    font-weight: 600;
}

.done.aprobado {
    color: #067647;
}
</style>
