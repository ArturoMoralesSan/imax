@extends('emails.layout')

@section('title', 'Solicitud de eliminación')
@section('preview', "{$delete->deleted_by} pide eliminar: {$delete->name}.")
@section('intro', 'Se solicita permiso para eliminar el siguiente registro.')

@section('content')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr>
    <td bgcolor="#fff4e0" style="padding:18px 22px;background-color:#fff4e0;border-radius:14px;">
      <p style="margin:0;font-size:14px;line-height:20px;color:#7a4a00;">Razón</p>
      <p style="margin:2px 0 0;font-size:17px;line-height:25px;font-weight:bold;color:#4a2d00;word-break:break-word;">{{ $delete->reason }}</p>
    </td>
  </tr>
</table>

<div style="height:16px;line-height:16px;font-size:0;">&nbsp;</div>
@include('emails.partials.details', ['rows' => [
    'ID' => $delete->record_id,
    'Nombre' => $delete->name,
    'Tipo' => ucfirst((string) $delete->type),
    'Sucursal' => $delete->branch,
    'Monto' => '$'.(is_numeric($delete->value) ? number_format((float) $delete->value, 2) : $delete->value),
    'Solicitado por' => $delete->deleted_by,
]])

@include('emails.partials.button', ['url' => $url, 'label' => 'Autorizar eliminación'])
<p style="margin:16px 0 0;font-size:14px;line-height:22px;color:#566179;text-align:center;">Al tocar el botón, el registro se elimina de inmediato. Si no estás de acuerdo, no hagas nada.</p>
@endsection
