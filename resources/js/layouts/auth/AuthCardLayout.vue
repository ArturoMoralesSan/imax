<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

defineProps<{
    title?: string;
    description?: string;
}>();

const year = new Date().getFullYear();
const appName = usePage().props.name as string;
</script>

<template>
    <main class="auth-page">
        <div class="auth-inner">
            <img
                src="/img/imax-logo1.png"
                alt="IMAX Durango"
                class="auth-logo"
            />

            <Card class="auth-card">
                <!-- Franja con los colores del logo y un destello que la recorre -->
                <div class="auth-card-strip" aria-hidden="true"><span /></div>

                <CardHeader class="auth-card-header">
                    <CardTitle as="h1" class="auth-card-title">
                        {{ title }}
                    </CardTitle>

                    <CardDescription class="auth-card-description">
                        {{ description }}
                    </CardDescription>
                </CardHeader>

                <CardContent class="auth-card-content">
                    <slot />
                </CardContent>
            </Card>

            <p class="auth-foot">© {{ year }} {{ appName }}</p>
        </div>
    </main>
</template>
