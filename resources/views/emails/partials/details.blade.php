{{-- Datos en renglones; en el teléfono la etiqueta va arriba del valor. Los vacíos no se muestran. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  @foreach (array_filter($rows, fn ($value) => filled($value)) as $label => $value)
  <tr>
    <td class="m-label" valign="top" width="35%" style="padding:12px 12px 12px 0;border-bottom:1px solid #e1e8f0;font-size:14px;line-height:22px;color:#566179;">{{ $label }}</td>
    <td class="m-value" valign="top" align="right" style="padding:12px 0;border-bottom:1px solid #e1e8f0;font-size:16px;line-height:22px;font-weight:bold;color:#1b2440;word-break:break-word;">{{ $value }}</td>
  </tr>
  @endforeach
</table>
