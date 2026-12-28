<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $asunto }}</title>
</head>
<body style="margin:0;padding:0;background:#F7F7F5;font-family:Arial,Helvetica,sans-serif;color:#374151;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F7F7F5;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#FFFFFF;border:1px solid #E5E7EB;">
    <tr><td style="background:#0F2942;padding:22px 32px;">
        <span style="font-size:22px;font-weight:bold;color:#FFFFFF;">RedFPE</span><br>
        <span style="font-size:13px;color:#D1D5DB;">Red de Formación Profesional para el Empleo</span>
    </td></tr>
    <tr><td style="padding:32px;">
        <h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#111827;">{{ $asunto }}</h1>
        <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Hola{{ $nombre ? ", {$nombre}" : '' }}:</p>
        @foreach($parrafos as $parrafo)
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">{!! $parrafo !!}</p>
        @endforeach
        <a href="{{ url('/') }}" style="display:inline-block;margin-top:10px;background:#1D5B79;color:#FFFFFF;text-decoration:none;font-size:15px;font-weight:bold;padding:12px 22px;">Ir a RedFPE</a>
    </td></tr>
    <tr><td style="padding:18px 32px;background:#F1F2EE;border-top:1px solid #E5E7EB;font-size:12px;line-height:1.6;color:#6B7280;">
        Recibes este correo porque tienes una cuenta en <a href="{{ url('/') }}" style="color:#1D5B79;">redfpe.es</a>. Si no quieres recibir más novedades, puedes <a href="{{ $baja }}" style="color:#1D5B79;">darte de baja</a>. Tu cuenta seguirá activa.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
