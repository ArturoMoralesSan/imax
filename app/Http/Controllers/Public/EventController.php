<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\EventPartner;
use App\Models\EventPhase;
use App\Services\EventConfirmation;
use App\Services\MercadoPago;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

/**
 * Página pública: ver los eventos, registrarse y pagar con Mercado Pago.
 */
class EventController extends Controller
{
    /** Minutos para pagar, y margen para que llegue el aviso antes de liberar el lugar. */
    private const PAY_MINUTES = 30;

    private const GRACE_MINUTES = 10;

    public function __construct(private MercadoPago $mercadoPago, private EventConfirmation $confirmation) {}

    public function index(): Response
    {
        EventAttendee::releaseExpired();

        [$ended, $events] = Event::query()->where('is_public', true)->with('phases')->orderBy('starts_at')->orderBy('id')->get()
            ->partition(fn (Event $e) => $e->hasEnded());

        return Inertia::render('public/Events', [
            'events' => $events->map(fn (Event $e) => $this->present($e))->values(),
            // Los concluidos, del más reciente al más antiguo.
            'ended' => $ended->reverse()->map(fn (Event $e) => $this->present($e))->values(),
            'eventsUrl' => route('home', absolute: false),
        ]);
    }

    public function show(Event $event): Response
    {
        abort_unless($event->is_public, 404);
        EventAttendee::releaseExpired();

        return Inertia::render('public/EventDetail', [
            'event' => $this->present($event),
            'partners' => $event->partners->map(fn (EventPartner $p) => [
                ...$p->only(['id', 'name', 'url']),
                'logo_url' => $p->logoUrl('public-events.partner-logo'),
            ]),
            'profiles' => EventAttendee::PROFILES,
            'eventsUrl' => route('home', absolute: false),
        ]);
    }

    public function image(Request $request, Event $event): BinaryFileResponse
    {
        $file = $event->imageFile($request->query('field') === 'image_mobile' ? 'image_mobile' : 'image');
        abort_unless($event->is_public && $file, 404);

        return response()->file($file);
    }

    public function partnerLogo(Event $event, EventPartner $partner): BinaryFileResponse
    {
        $file = $partner->logoFile();
        abort_unless($event->is_public && $file, 404);

        return response()->file($file);
    }

    public function register(Request $request, Event $event): HttpResponse
    {
        abort_unless($event->isListed(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[\d\s()+-]{10,20}$/'],
            'email' => ['required', 'email', 'max:255'],
            'profile' => ['required', Rule::in(array_keys(EventAttendee::PROFILES))],
            // El precio que la persona vio: si cambió mientras llenaba el formulario, se le avisa.
            'price' => ['required', 'numeric'],
        ], [
            'phone.regex' => 'Escribe un celular de 10 dígitos.',
            'profile.required' => 'Elige la opción que te describe.',
        ], ['name' => 'nombre', 'phone' => 'celular', 'email' => 'correo', 'profile' => 'perfil', 'price' => 'precio']);

        $attendee = $this->reserve($event, null, function (Event $event) use ($data) {
            if (abs($event->currentPrice() - (float) $data['price']) >= 0.01) {
                $this->fail('El precio acaba de cambiar. Revísalo y vuelve a intentarlo.');
            }

            $attendee = new EventAttendee(['name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'], 'profile' => $data['profile']]);
            $attendee->event_id = $event->id;
            $attendee->token = (string) Str::uuid();

            return $attendee;
        });

        return $this->pay($attendee, fn () => $attendee->delete());
    }

    /**
     * Quien no terminó de pagar lo intenta de nuevo con el mismo registro.
     */
    public function retry(EventAttendee $attendee): HttpResponse
    {
        abort_unless($attendee->event->isListed(), 404);

        if ($attendee->status === 'paid') {
            return to_route('public-events.result', $attendee->token);
        }

        $attendee = $this->reserve($attendee->event, $attendee, fn () => $attendee);

        return $this->pay($attendee, fn () => $attendee->forceFill(['status' => 'interested', 'hold_until' => null])->save());
    }

    public function result(Request $request, EventAttendee $attendee): Response|RedirectResponse
    {
        $paymentId = $request->query('payment_id');

        // Al regresar de pagar no se espera al aviso. Si la consulta falla, el aviso lo resuelve.
        if ($attendee->status !== 'paid' && is_string($paymentId) && ctype_digit($paymentId) && $this->mercadoPago->enabled()) {
            rescue(fn () => $this->mercadoPago->sync($paymentId));
        }

        EventAttendee::releaseExpired();
        $attendee->refresh();
        $event = $attendee->event;

        return Inertia::render('public/EventResult', [
            'attendee' => [
                ...$attendee->only(['name', 'status', 'amount', 'phase']),
                'folio' => $attendee->status === 'paid' ? $attendee->folio : null,
                'qr_url' => $attendee->status === 'paid' ? route('public-events.qr', $attendee->token, false) : null,
                'emailed_to' => $attendee->emailed_at ? $attendee->email : null,
                'whatsapp_url' => $attendee->status === 'paid' ? $this->confirmation->shareUrl($attendee) : null,
            ],
            'event' => [
                ...$event->only(['name', 'location']),
                'starts_at' => $this->longDate($event->starts_at),
                // El cartel solo se entrega mientras el evento esté publicado.
                'image_url' => $event->is_public ? $event->imageUrl('image', 'public-events.image') ?? $event->imageUrl('image_mobile', 'public-events.image') : null,
            ],
            // Mercado Pago regresa "null" o "rejected" cuando no se cobró.
            'rejected' => in_array($request->query('status'), ['rejected', 'null'], true),
            'retryUrl' => $event->isListed() ? route('public-events.retry', $attendee->token, false) : null,
            'eventsUrl' => route('home', absolute: false),
        ]);
    }

    public function qr(EventAttendee $attendee): HttpResponse
    {
        $png = $attendee->qrPng();
        abort_unless($png, 404);

        return response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=3600']);
    }

    /**
     * Aparta el lugar. El evento se bloquea para que dos personas no tomen el último.
     *
     * @param  callable(Event): EventAttendee  $make
     */
    private function reserve(Event $event, ?EventAttendee $current, callable $make): EventAttendee
    {
        EventAttendee::releaseExpired();

        return DB::transaction(function () use ($event, $current, $make) {
            $event = Event::query()->lockForUpdate()->findOrFail($event->id);

            if ($reason = $this->closedReason($event, $current)) {
                $this->fail($reason);
            }

            if (! $this->payable($event)) {
                $this->fail('El pago en línea no está disponible por ahora.');
            }

            $attendee = $make($event);
            $price = $event->currentPrice();
            $attendee->forceFill([
                'amount' => $price,
                'phase' => $event->currentPhase()?->name,
                // Sin costo no hay nada que cobrar: el lugar queda confirmado.
                'status' => $price > 0 ? 'pending' : 'paid',
                'hold_until' => $price > 0 ? now()->addMinutes(self::PAY_MINUTES + self::GRACE_MINUTES) : null,
            ])->save();

            return $attendee;
        });
    }

    private function pay(EventAttendee $attendee, callable $undo): HttpResponse
    {
        // Evento sin costo: el lugar ya quedó confirmado.
        if ($attendee->status === 'paid') {
            $this->confirmation->email($attendee);

            return to_route('public-events.result', $attendee->token);
        }

        try {
            $url = $this->mercadoPago->checkoutUrl($attendee, now()->addMinutes(self::PAY_MINUTES));
        } catch (Throwable $e) {
            report($e);
            $undo();
            $this->fail('No pudimos abrir Mercado Pago. Intenta de nuevo en unos minutos.');
        }

        return Inertia::location($url);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['sale' => $message]);
    }

    /**
     * Por qué no se puede comprar ahora, o null si la venta está abierta.
     */
    private function closedReason(Event $event, ?EventAttendee $except = null): ?string
    {
        if ($event->hasEnded()) {
            return 'Evento concluido';
        }

        if ($event->starts_at->isPast()) {
            return 'La venta ya cerró.';
        }

        if ($event->phases->isNotEmpty() && ! $event->currentPhase()) {
            $next = $event->phases->first(fn (EventPhase $p) => $p->starts_at->isFuture());

            return $next ? "La venta abre el {$this->longDate($next->starts_at)}." : 'La venta ya terminó.';
        }

        $available = $event->available($except);

        if ($available !== null && $available < 1) {
            return 'Cupo lleno.';
        }

        return null;
    }

    /**
     * Sin las credenciales de Mercado Pago solo se puede registrar a los eventos sin costo.
     */
    private function payable(Event $event): bool
    {
        return $event->currentPrice() <= 0 || $this->mercadoPago->enabled();
    }

    private function present(Event $event): array
    {
        $current = $event->currentPhase();

        return [
            ...$event->only(['id', 'name', 'description', 'location']),
            'starts_iso' => $event->starts_at->toIso8601String(),
            'date' => $event->starts_at->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY'),
            'time' => $this->schedule($event),
            'day' => $event->starts_at->format('d'),
            'month' => $event->starts_at->locale('es')->isoFormat('MMM'),
            'image_url' => $event->imageUrl('image', 'public-events.image'),
            'image_mobile_url' => $event->imageUrl('image_mobile', 'public-events.image'),
            'price' => $event->currentPrice(),
            'available' => $event->available(),
            'ended' => $event->hasEnded(),
            'closed' => $this->closedReason($event),
            'payable' => $this->payable($event),
            'phases' => $event->phases->map(fn (EventPhase $p) => [
                ...$p->only(['id', 'name', 'price']),
                'starts_at' => $this->shortDate($p->starts_at),
                'ends_at' => $p->ends_at ? $this->shortDate($p->ends_at) : null,
                'state' => match (true) {
                    $p->is($current) => 'current',
                    $p->starts_at->isFuture() => 'upcoming',
                    default => 'past',
                },
            ]),
            'url' => route('public-events.show', $event, false),
            'action' => route('public-events.register', $event, false),
        ];
    }

    /**
     * Horario del evento; si termina otro día, se dice cuándo.
     */
    private function schedule(Event $event): string
    {
        $start = $event->starts_at->format('g:i A');

        return match (true) {
            $event->ends_at === null => $start,
            $event->ends_at->isSameDay($event->starts_at) => "{$start} a {$event->ends_at->format('g:i A')}",
            default => "{$start}, termina el {$event->ends_at->locale('es')->isoFormat('D [de] MMMM')}",
        };
    }

    private function longDate(\DateTimeInterface $date): string
    {
        return CarbonImmutable::instance($date)->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY, hh:mm A');
    }

    private function shortDate(\DateTimeInterface $date): string
    {
        return CarbonImmutable::instance($date)->locale('es')->isoFormat('D MMM, hh:mm A');
    }
}
