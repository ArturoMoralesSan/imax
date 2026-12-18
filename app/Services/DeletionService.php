<?php

namespace App\Services;

use App\Mail\DeletionRequestedMail;
use App\Models\DeleteHistory;
use App\Models\Expense;
use App\Models\Service;
use App\Models\User;
use App\Notifications\DeletionRequestedNotification;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Las sucursales no borran: piden la eliminación y el administrador la autoriza.
 */
class DeletionService
{
    public function request(Service|Expense $record, string $reason, User $user): DeleteHistory
    {
        $isService = $record instanceof Service;

        $request = DB::transaction(function () use ($record, $reason, $user, $isService) {
            $locked = $record::query()->lockForUpdate()->findOrFail($record->id);

            if ($locked->delete_requested) {
                throw ValidationException::withMessages(['reason' => 'Este registro ya tiene una solicitud pendiente.']);
            }

            $locked->update(['delete_requested' => true]);

            return DeleteHistory::create([
                'record_id' => $locked->id,
                'type' => $isService ? 'servicio' : 'gasto',
                'name' => $isService ? (string) $locked->patient : $locked->person_name,
                'branch' => $locked->branch->name,
                'value' => (string) ($isService ? $locked->cost : $locked->amount),
                'reason' => $reason,
                'deleted_by' => $user->name,
            ]);
        });

        Notification::send(Notify::approvers(), new DeletionRequestedNotification($request));
        $this->mail($request);

        return $request;
    }

    public function approve(DeleteHistory $request): void
    {
        $this->review($request, DeleteHistory::APPROVED, fn ($record) => $record?->delete());
    }

    public function reject(DeleteHistory $request): void
    {
        $this->review($request, DeleteHistory::REJECTED, fn ($record) => $record?->update(['delete_requested' => false]));
    }

    /**
     * Borrado directo del administrador: cierra también la solicitud que hubiera.
     */
    public function delete(Service|Expense $record): void
    {
        DB::transaction(function () use ($record) {
            DeleteHistory::query()
                ->where('type', $record instanceof Service ? 'servicio' : 'gasto')
                ->where('record_id', $record->id)
                ->where('status', DeleteHistory::PENDING)
                ->update(['status' => DeleteHistory::APPROVED]);

            $record->delete();
        });
    }

    private function review(DeleteHistory $request, string $status, callable $apply): void
    {
        DB::transaction(function () use ($request, $status, $apply) {
            // Condición en el UPDATE: dos autorizaciones a la vez no se aplican dos veces.
            $taken = DeleteHistory::query()
                ->whereKey($request->id)
                ->where('status', DeleteHistory::PENDING)
                ->update(['status' => $status]);

            if (! $taken) {
                throw ValidationException::withMessages(['status' => 'Esta solicitud ya fue atendida.']);
            }

            $apply($request->record());
        });

        $request->refresh();
    }

    /**
     * Si el correo falla, la solicitud queda registrada y visible en el panel.
     */
    private function mail(DeleteHistory $request): void
    {
        $emails = config('imax.deletion_emails');

        if ($emails === []) {
            return;
        }

        try {
            Mail::to($emails)->send(new DeletionRequestedMail($request));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
