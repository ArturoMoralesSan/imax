@extends('emails.layout')

@section('title', 'Restablece tu contraseña')
@section('preview', 'Usa el botón de este correo para crear una contraseña nueva.')

@section('content')
<p style="margin:0 0 16px;font-size:18px;line-height:26px;font-weight:bold;color:#1b2440;">Hola{{ $name ? ', '.$name : '' }}:</p>
<p style="margin:0;">Recibimos una solicitud para restablecer la contraseña de tu cuenta. Usa el siguiente botón para crear una nueva.</p>

@include('emails.partials.button', ['url' => $url, 'label' => 'Restablecer contraseña'])

<p style="margin:28px 0 0;font-size:14px;line-height:22px;color:#566179;">Si no lo solicitaste, ignora este correo: tu contraseña seguirá siendo la misma.</p>
<p style="margin:16px 0 0;font-size:14px;line-height:22px;color:#566179;">¿No funciona el botón? Copia esta dirección en tu navegador:<br><a href="{{ $url }}" style="color:#17618a;word-break:break-all;">{{ $url }}</a></p>
@endsection
