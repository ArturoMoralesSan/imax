<?php

namespace App\Notifications;

use App\Models\DeleteHistory;
use Illuminate\Notifications\Notification;

/**
 * Una sucursal pidió eliminar un servicio o gasto: requiere autorización.
 */
class DeletionRequestedNotification extends Notification
{
    public function __construct(public DeleteHistory $request) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'deletion_requested';
    }

    public function toArray(object $notifiable): array
    {
        $r = $this->request;

        return [
            'title' => 'Solicitud de eliminación',
            'message' => "{$r->deleted_by} pide eliminar el {$r->type} de {$r->name} ({$r->branch}).",
            'reason' => $r->reason,
            'type' => $r->type,
            'name' => $r->name,
            'request_id' => $r->id,
            'url' => '/admin/delete-requests',
        ];
    }
}
