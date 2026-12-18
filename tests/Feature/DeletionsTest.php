<?php

namespace Tests\Feature;

use App\Mail\DeletionRequestedMail;
use App\Models\DeleteHistory;
use App\Models\Expense;
use App\Models\Service;
use App\Notifications\DeletionRequestedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Feature\Concerns\BuildsClinic;
use Tests\TestCase;

class DeletionsTest extends TestCase
{
    use BuildsClinic, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClinic();
        Mail::fake();
        config(['imax.deletion_emails' => ['avisos@example.com']]);
    }

    private function requestDeletion(): DeleteHistory
    {
        $service = $this->createService();
        $this->actingAs($this->encargado)
            ->post("/admin/services/{$service->id}/delete-request", ['reason' => 'Capturado dos veces'])
            ->assertSessionHasNoErrors();

        return DeleteHistory::query()->latest('id')->firstOrFail();
    }

    public function test_la_sucursal_solicita_y_el_administrador_autoriza(): void
    {
        Notification::fake();
        $request = $this->requestDeletion();

        $this->assertSame(['pendiente', 'servicio'], [$request->status, $request->type]);
        $this->assertTrue((bool) Service::find($request->record_id)->delete_requested);
        Mail::assertSent(DeletionRequestedMail::class);
        Notification::assertSentTo($this->admin, DeletionRequestedNotification::class);

        // El encargado no borra ni autoriza, y no puede repetir la solicitud.
        $this->delete("/admin/services/{$request->record_id}")->assertForbidden();
        $this->post("/admin/delete-requests/{$request->id}/approve")->assertForbidden();
        $this->post("/admin/services/{$request->record_id}/delete-request", ['reason' => 'x'])->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)->post("/admin/delete-requests/{$request->id}/approve")->assertSessionHasNoErrors();
        $this->assertNull(Service::find($request->record_id));
        $this->assertSame('aprobado', $request->refresh()->status);
        $this->post("/admin/delete-requests/{$request->id}/approve")->assertSessionHasErrors('status');
    }

    public function test_rechazar_conserva_el_registro(): void
    {
        $request = $this->requestDeletion();
        $this->actingAs($this->admin)->post("/admin/delete-requests/{$request->id}/reject");

        $this->assertSame('cancelado', $request->refresh()->status);
        $this->assertFalse((bool) Service::find($request->record_id)->delete_requested);
    }

    public function test_el_enlace_del_correo_pide_confirmacion_y_va_firmado(): void
    {
        $request = $this->requestDeletion();
        auth()->logout();

        $this->get("/aprobar-solicitudes/{$request->id}")->assertForbidden();

        $url = URL::signedRoute('deletions.review', ['deletion' => $request->id]);
        $this->head($url)->assertOk();
        $this->assertNotNull(Service::find($request->record_id));

        $this->get($url)->assertOk()->assertInertia(fn (Page $p) => $p->component('public/DeletionReview')->where('deletion.status', 'aprobado'));
        $this->assertNull(Service::find($request->record_id));

        // Volver a abrir el enlace solo muestra el resultado.
        $this->get($url)->assertOk();
    }

    public function test_gastos_con_solicitud_y_borrado_directo(): void
    {
        $this->actingAs($this->encargado)->post('/admin/expenses', [
            'branch_id' => $this->centro->id, 'type_expense_id' => $this->type->id, 'amount' => 99.9, 'person_name' => 'Papelería Uno',
        ])->assertSessionHasNoErrors();
        $expense = Expense::firstOrFail();
        $this->post("/admin/expenses/{$expense->id}/delete-request", ['reason' => 'Error'])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->delete("/admin/expenses/{$expense->id}");
        $this->assertNull(Expense::find($expense->id));
        $this->assertSame('aprobado', DeleteHistory::first()->status);
    }
}
