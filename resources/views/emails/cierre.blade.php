@extends('emails.layout')

@php($day = \Carbon\CarbonImmutable::parse($date)->locale('es')->isoFormat('D [de] MMMM [de] YYYY'))

@section('title', 'Cierre diario')
@section('preview', "Cierre del {$day} de todas las sucursales. El PDF va adjunto.")
@section('intro', $day)

@section('content')
<p style="margin:0 0 24px;">Se ha completado el cierre diario de todas las sucursales en Durango.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td bgcolor="#eaf4fb" style="padding:20px 24px;background-color:#eaf4fb;border-radius:14px;">
      <p style="margin:0;font-size:17px;line-height:24px;font-weight:bold;color:#182962;">PDF adjunto</p>
      <p style="margin:4px 0 0;font-size:15px;line-height:23px;color:#46526b;">Incluye el desglose por sucursal y el monto de efectivo a recoger.</p>
    </td>
  </tr>
</table>
@endsection
