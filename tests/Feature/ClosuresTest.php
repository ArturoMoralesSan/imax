<?php

namespace Tests\Feature;

use App\Mail\DailyClosureReportMail;
use App\Models\DailyClosure;
use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Concerns\BuildsClinic;
use Tests\TestCase;

class ClosuresTest extends TestCase
{
    use BuildsClinic, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(20, 0));
        $this->buildClinic();
        Mail::fake();
        config(['imax.auto_close_token' => 'secreto', 'imax.closure_emails' => ['cierres@example.com'], 'imax.closure_bcc' => []]);
    }

    public function test_cierra_una_sola_vez_y_reenvia_el_corte(): void
    {
        $this->createService(['payments' => [['id' => $this->cash->id, 'cost' => 500], ['id' => $this->card->id, 'cost' => 300]]]);
        Expense::create(['branch_id' => $this->centro->id, 'type_expense_id' => $this->type->id, 'amount' => 120, 'person_name' => 'X', 'date' => today()]);

        $this->get('/auto/cierre-dia/secreto')->assertOk();
        $this->get('/auto/cierre-dia/secreto')->assertOk();

        $this->assertSame(2, DailyClosure::count());
        $closure = DailyClosure::where('branch_id', $this->centro->id)->firstOrFail();
        $this->assertEquals(
            [500, 300, 0, 120, 680, 380],
            [$closure->cash_total, $closure->card_total, $closure->transfer_total, $closure->expenses, $closure->total, $closure->total_delivery],
        );
        // Cada llamada envía el corte, aunque el día ya esté cerrado.
        Mail::assertSent(DailyClosureReportMail::class, 2);

        $this->actingAs($this->admin)->get('/admin/closures')->assertOk();
        $this->get('/admin/reports/closures/'.today()->toDateString())->assertHeader('content-type', 'application/pdf');
    }

    public function test_token_y_hora(): void
    {
        $this->get('/auto/cierre-dia/otro')->assertForbidden();
        $this->travelTo(now()->setTime(9, 0));
        $this->get('/auto/cierre-dia/secreto')->assertSee('Aún no es hora');
        $this->assertSame(0, DailyClosure::count());

        config(['imax.auto_close_token' => '']);
        $this->get('/auto/cierre-dia/x')->assertForbidden();
    }
}
