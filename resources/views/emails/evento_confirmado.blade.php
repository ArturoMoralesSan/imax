@extends('emails.layout')

@section('title', $attendee->amount > 0 ? '¡Gracias por tu compra!' : '¡Gracias por acompañarnos!')
@section('preview', "Tu folio es {$attendee->folio}. Te esperamos en {$event->name}.")
@section('intro', "{$attendee->name}, tu lugar está confirmado.")

@section('content')
@if ($poster)
<img src="{{ $poster }}" alt="{{ $event->name }}" width="280" style="display:block;width:100%;max-width:280px;height:auto;margin:0 auto 28px;border-radius:14px;">
@endif

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;">
  <tr>
    <td align="center" bgcolor="#eaf4fb" style="padding:26px 20px;background-color:#eaf4fb;border:2px dashed #9ccbe6;border-radius:16px;">
      <p style="margin:0;font-size:14px;line-height:20px;color:#46526b;">Tu folio</p>
      <p style="margin:2px 0 0;font-size:36px;line-height:44px;font-weight:bold;color:#182962;">{{ $attendee->folio }}</p>
      @if ($qr)
      <img src="{{ $message->embedData($qr, 'qr.png', 'image/png') }}" alt="Código QR de tu entrada" width="220" height="220" style="display:block;width:220px;height:220px;margin:16px auto;border-radius:12px;">
      <p style="margin:0;font-size:15px;line-height:22px;color:#46526b;">Presenta este código QR en la entrada.<br>Es personal y sirve una sola vez.</p>
      @else
      <p style="margin:6px 0 0;font-size:15px;line-height:22px;color:#46526b;">Preséntalo el día del evento.</p>
      @endif
    </td>
  </tr>
</table>

<div style="height:20px;line-height:20px;font-size:0;">&nbsp;</div>
@include('emails.partials.details', ['rows' => [
    'Evento' => $event->name,
    'Fecha' => $event->longDate(),
    'Lugar' => $event->location ?: 'Por definir',
    'Pagado' => $attendee->amount > 0 ? '$'.number_format($attendee->amount, 2).' MXN' : null,
]])

@if ($url)
@include('emails.partials.button', ['url' => $url, 'label' => 'Ver mi entrada'])
@endif
@endsection
