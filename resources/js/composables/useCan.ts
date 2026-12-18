import { usePage } from '@inertiajs/vue3';

/** Permiso del usuario actual, para mostrar u ocultar botones. El servidor siempre lo valida. */
export function useCan() {
    const page = usePage<{ auth: { permissions: string[] } }>();

    return (permission: string): boolean => {
        const list = page.props.auth?.permissions ?? [];

        return list.includes('*') || list.includes(permission);
    };
}
