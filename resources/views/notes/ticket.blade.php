@php
    $dias = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    // La hora sale de created_at; si el servicio se capturó otro día, solo la fecha del servicio.
    $creado = $service->created_at?->timezone(config('app.timezone'));
    $mismoDia = $creado && $service->date && $creado->isSameDay($service->date);
    $momento = $mismoDia ? $creado : ($service->date ?? $creado);
    $fecha = $momento
        ? $dias[$momento->dayOfWeek].', '.$meses[$momento->month - 1].' '.$momento->format('j, Y')
            .($mismoDia ? ' '.$momento->format('g:i:s').' '.($momento->format('A') === 'AM' ? 'a.m.' : 'p.m.') : '')
        : '';

    $money = fn ($v) => '$'.number_format((float) $v, 2);
    $folio = $service->folio ?: $service->id;
    $estudios = $service->studies;
    $total = $service->cost;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $folio }}</title>
    <style>
        /* Impresora térmica de 80 mm: el área imprimible real es de ~72 mm */
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        html, body { background: #fff; }
        body { width: 72mm; margin: 0 auto; padding: 4mm 1mm 12mm; font: 12.5px/1.4 Arial, Helvetica, sans-serif; color: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .logo { text-align: center; margin-bottom: 4mm; }
        .logo img { width: 40mm; height: auto; filter: grayscale(1) brightness(.6) contrast(6); /* negro sólido en térmica */ }
        .head div { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 1px 0; font-weight: normal; }
        .items { margin-top: 5mm; }
        .items th { text-align: left; font-weight: bold; padding-bottom: 2px; }
        .items .cant { width: 10mm; }
        .items .val { width: 20mm; text-align: right; }
        .totals { margin-top: 2mm; }
        .totals td:first-child { text-align: right; padding-right: 4mm; }
        .totals td:last-child { width: 20mm; text-align: right; }
        .totals .tot td { font-weight: bold; }
        .letter { margin-top: 3mm; font-size: 10.5px; }
        .thanks { margin-top: 5mm; text-align: center; }
        .actions { margin-top: 12px; text-align: center; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    <div class="logo"><img src="{{ asset('img/imax-logo1.png') }}" alt="{{ $appName }}"></div>

    <div class="head">
        <div>{{ $appName }}</div>
        <div>Sucursal {{ $service->branch?->name }}</div>
        <div>Folio - {{ $folio }}</div>
        <div>{{ $fecha }}</div>
        <div>Vendedor: {{ $seller }}</div>
        @if ($service->patient)<div>Paciente: {{ $service->patient }}</div>@endif
        @if ($service->doctor)<div>Doctor: {{ $service->doctor->name }} {{ $service->doctor->last_name }}</div>@endif
    </div>

    <table class="items">
        <thead>
            <tr><th class="cant">Cant</th><th>Descripción</th><th class="val">Monto</th></tr>
        </thead>
        <tbody>
            @forelse ($estudios as $estudio)
                <tr>
                    <td class="cant">1</td>
                    <td>{{ $estudio->name }}</td>
                    {{-- El sistema guarda el importe por servicio, no por estudio. --}}
                    <td class="val">{{ $loop->count === 1 ? $money($total) : '' }}</td>
                </tr>
            @empty
                <tr><td class="cant">1</td><td>Servicio</td><td class="val">{{ $money($total) }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td>{{ $money($total) }}</td></tr>
        <tr class="tot"><td>Total a pagar</td><td>{{ $money($total) }}</td></tr>
        @foreach ($service->payments as $payment)
            <tr><td>{{ $payment->name }}</td><td>{{ $money($payment->pivot->cost) }}</td></tr>
        @endforeach
        <tr><td>Total pagado</td><td>{{ $money($total) }}</td></tr>
    </table>

    <div class="letter">Son: {{ $letter }}</div>

    <div class="thanks">¡Gracias por su preferencia!</div>

    <div class="actions"><button onclick="window.print()">Imprimir</button></div>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
