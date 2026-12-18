import { router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

const danger = { confirmButtonColor: '#e83e4d', cancelButtonText: 'Cancelar', showCancelButton: true, reverseButtons: true } as const;

/** Pide confirmación y elimina. */
export const confirmDelete = async (url: string, title: string, text = 'Esta acción no se puede deshacer.'): Promise<void> => {
    const result = await Swal.fire({ ...danger, icon: 'warning', title, text, confirmButtonText: 'Sí, eliminar' });

    if (result.isConfirmed) {
        router.delete(url, { preserveScroll: true });
    }
};

/** Las sucursales no eliminan: envían el motivo y el administrador autoriza. */
export const requestDeletion = async (url: string, title: string): Promise<void> => {
    const result = await Swal.fire({
        ...danger,
        icon: 'question',
        title,
        text: 'El administrador recibirá la solicitud y decidirá si se elimina.',
        input: 'textarea',
        inputLabel: 'Motivo',
        inputAttributes: { maxlength: '1000' },
        inputValidator: (value) => (value.trim() ? null : 'Escribe el motivo de la eliminación.'),
        confirmButtonText: 'Enviar solicitud',
        confirmButtonColor: '#182962',
    });

    if (result.isConfirmed) {
        router.post(url, { reason: result.value }, { preserveScroll: true });
    }
};

/** Autoriza o rechaza una solicitud de eliminación. */
export const reviewDeletion = async (
    urls: { approve: string; reject: string },
    action: 'approve' | 'reject',
    request: { name: string; type: string; reason?: string | null },
): Promise<void> => {
    const approve = action === 'approve';
    const result = await Swal.fire({
        ...danger,
        icon: approve ? 'warning' : 'question',
        title: approve ? `¿Eliminar el ${request.type} de ${request.name}?` : '¿Rechazar la solicitud?',
        text: approve ? `Motivo: ${request.reason || 'sin motivo'}. Se borrará definitivamente.` : 'El registro se conserva y podrá volver a solicitarse.',
        confirmButtonText: approve ? 'Autorizar y eliminar' : 'Rechazar',
        confirmButtonColor: approve ? '#e83e4d' : '#182962',
    });

    if (result.isConfirmed) {
        router.post(approve ? urls.approve : urls.reject, {}, { preserveScroll: true });
    }
};
