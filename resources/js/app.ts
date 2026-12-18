import { createInertiaApp } from '@inertiajs/vue3';

import { initializeTheme } from '@/composables/useAppearance';

import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),

    layout: (name) => {
        switch (true) {
            // ==========================================
            // PÁGINAS PÚBLICAS (sin panel)
            // ==========================================
            case name.startsWith('public/'):
                return null;

            // ==========================================
            // AUTENTICACIÓN
            // ==========================================
            case name.startsWith('auth/'):
                return AuthLayout;

            // ==========================================
            // CONFIGURACIÓN
            // ==========================================
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];

            // ==========================================
            // ADMIN
            // ==========================================
            default:
                return AppLayout;
        }
    },

    progress: {
        color: '#006cff',
    },
});

initializeTheme();

initializeFlashToast();
