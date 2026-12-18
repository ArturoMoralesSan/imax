<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeleteHistory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Notificaciones internas (campana del encabezado).
 */
class NotificationController extends Controller
{
    /**
     * Datos compartidos con todas las páginas: no leídas + últimas 15.
     */
    public static function summary(User $user): array
    {
        $items = $user->notifications()->latest()->limit(15)->get();

        // Estado actual de cada solicitud, para saber si aún se puede autorizar.
        $ids = $items->pluck('data.request_id')->filter()->unique();
        $statuses = $ids->isEmpty() ? collect() : DeleteHistory::query()->whereIn('id', $ids)->pluck('status', 'id');

        return [
            'unread' => $user->unreadNotifications()->count(),
            'canApprove' => $user->can('delete-requests.approve'),
            'items' => $items->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'data' => [...$n->data, 'request_status' => $statuses[$n->data['request_id'] ?? 0] ?? null],
                'read_at' => $n->read_at,
                'created_at' => $n->created_at,
            ])->values(),
        ];
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        return $request->boolean('go') && $url ? redirect($url) : back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
