<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAttendee;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cobro con Checkout Pro: la tarjeta se captura en Mercado Pago, nunca aquí.
 */
class MercadoPago
{
    public function __construct(private EventConfirmation $confirmation) {}

    public function enabled(): bool
    {
        return filled(config('services.mercadopago.access_token'));
    }

    /**
     * Crea el cobro y devuelve la dirección de Mercado Pago donde se paga.
     */
    public function checkoutUrl(EventAttendee $attendee, CarbonInterface $expires): string
    {
        $result = route('public-events.result', $attendee->token);
        $data = [
            'items' => [[
                'id' => "evento-{$attendee->event_id}",
                'title' => trim("{$attendee->event->name} {$attendee->phase}"),
                'quantity' => 1,
                'unit_price' => $attendee->amount,
                'currency_id' => 'MXN',
            ]],
            'payer' => ['name' => $attendee->name, 'email' => $attendee->email],
            'external_reference' => $attendee->token,
            // Solo pagos inmediatos: OXXO o cajero tardan días y el lugar se aparta por minutos.
            'payment_methods' => ['excluded_payment_types' => [['id' => 'ticket'], ['id' => 'atm'], ['id' => 'bank_transfer']]],
            'binary_mode' => true,
            'statement_descriptor' => 'IMAX',
            'expires' => true,
            'expiration_date_to' => $expires->format('Y-m-d\TH:i:s.vP'),
        ];

        // Mercado Pago solo acepta direcciones https; en local se paga pero no regresa ni avisa.
        if (str_starts_with($result, 'https://')) {
            $data += [
                'back_urls' => ['success' => $result, 'pending' => $result, 'failure' => $result],
                'auto_return' => 'approved',
                'notification_url' => route('mercadopago.webhook'),
            ];
        }

        return $this->client()->post('/checkout/preferences', $data)->throw()->json('init_point')
            ?? throw new \RuntimeException('Mercado Pago no devolvió la dirección de pago.');
    }

    /**
     * Consulta un pago en Mercado Pago y actualiza al asistente. Lo que diga
     * el aviso o la URL de regreso no se cree: solo cuenta esta consulta.
     */
    public function sync(string $paymentId): void
    {
        $response = $this->client()->get("/v1/payments/{$paymentId}");

        if ($response->notFound()) {
            return;
        }

        $payment = $response->throw()->json();
        $reference = $payment['external_reference'] ?? null;

        if (! $reference) {
            return;
        }

        DB::transaction(function () use ($payment, $reference, $paymentId) {
            // Primero el evento y luego el asistente, igual que al apartar: en otro orden se bloquearían entre sí.
            Event::query()->whereKey(EventAttendee::query()->where('token', $reference)->value('event_id'))->lockForUpdate()->first();
            $attendee = EventAttendee::query()->where('token', $reference)->lockForUpdate()->first();

            if (! $attendee) {
                Log::warning('Pago de Mercado Pago sin asistente', ['payment' => $paymentId, 'status' => $payment['status'] ?? null]);

                return;
            }

            $known = $attendee->mp_payment_id === $paymentId;

            match ($payment['status'] ?? null) {
                'approved' => $known ? null : $this->approve($attendee, $paymentId, $payment),
                'refunded', 'charged_back' => $known && $attendee->status === 'paid' ? $this->refund($attendee, $paymentId) : null,
                default => null,
            };
        });
    }

    private function approve(EventAttendee $attendee, string $paymentId, array $payment): void
    {
        if (($payment['currency_id'] ?? null) !== 'MXN') {
            Log::warning('Pago de Mercado Pago en otra moneda', ['payment' => $paymentId]);

            return;
        }

        if ($attendee->status === 'paid') {
            $attendee->addNote("Pago duplicado de Mercado Pago #{$paymentId}: revisar devolución.");
            $attendee->save();

            return;
        }

        $attendee->forceFill([
            'status' => 'paid',
            'amount' => $payment['transaction_amount'],
            'payment_method' => 'mercado_pago',
            'mp_payment_id' => $paymentId,
            'hold_until' => null,
        ])->save();

        // Con el pago ya guardado: un correo lento no debe retener el registro.
        DB::afterCommit(fn () => $this->confirmation->email($attendee));
    }

    private function refund(EventAttendee $attendee, string $paymentId): void
    {
        $attendee->status = 'interested';
        $attendee->addNote("Mercado Pago devolvió el pago #{$paymentId}.");
        $attendee->save();
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl('https://api.mercadopago.com')
            ->withToken((string) config('services.mercadopago.access_token'))
            ->acceptJson()
            ->timeout(15);
    }
}
