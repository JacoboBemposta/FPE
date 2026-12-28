<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $terminada ? 'Tu material ya está disponible' : 'Hemos recibido tu solicitud' }}</title>
</head>
<body style="margin:0;padding:0;background:#F7F7F5;font-family:Arial,Helvetica,sans-serif;color:#374151;">
<div style="display:none;max-height:0;overflow:hidden;">{{ $terminada ? 'Es un borrador: revísalo por completo antes de usarlo en el aula.' : 'Te avisaremos por correo cuando esté terminado. Será un borrador que tendrás que revisar.' }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F7F7F5;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#FFFFFF;border:1px solid #E5E7EB;">
    <tr><td style="background:#0F2942;padding:22px 32px;">
        <span style="font-size:22px;font-weight:bold;color:#FFFFFF;">RedFPE</span><br>
        <span style="font-size:13px;color:#D1D5DB;">Red de Formación Profesional para el Empleo</span>
    </td></tr>
    <tr><td style="padding:32px 32px 8px;">
        <h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#111827;">{{ $terminada ? 'Tu material ya está disponible' : 'Hemos recibido tu solicitud' }}</h1>
        <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Hola{{ $nombre ? ", {$nombre}" : '' }}:</p>
        <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
            @if($terminada)
                Hemos terminado de generar lo que nos pediste.{{ $adjuntos ? ' Lo encontrarás adjunto a este correo.' : ' Puedes descargarlo con el botón de más abajo.' }}
            @else
                Tu solicitud está registrada. <strong style="color:#111827;">Cuando esté completa, recibirás {{ $presentacion ? 'la presentación' : 'el material' }} en este mismo correo.</strong> No tienes que hacer nada más.
            @endif
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ECF2F7;margin:0 0 24px;">
            @foreach(['Documento' => $tipo, 'Certificado' => $certificado, 'Contenido' => $contenido] as $rotulo => $valor)
                <tr>
                    <td valign="top" style="padding:{{ $loop->first ? 14 : 5 }}px 8px {{ $loop->last ? 14 : 5 }}px 18px;width:95px;font-size:13px;color:#6B7280;">{{ $rotulo }}</td>
                    <td valign="top" style="padding:{{ $loop->first ? 14 : 5 }}px 18px {{ $loop->last ? 14 : 5 }}px 0;font-size:14px;line-height:1.45;color:#111827;font-weight:bold;">{{ $valor }}</td>
                </tr>
            @endforeach
        </table>
    </td></tr>
    @unless($terminada)
    <tr><td style="padding:0 32px 24px;">
        <h2 style="margin:0 0 8px;font-size:16px;color:#0F2942;">¿Cuánto tardará?</h2>
        <p style="margin:0;font-size:15px;line-height:1.6;">
            Puede tardar <strong style="color:#111827;">más de 24 horas</strong>. Depende de la disponibilidad del sistema, de la extensión del contenido y de los cursos solicitados antes, que se redactan por orden de llegada.
            @if($en_curso)
                Tu solicitud ya se está redactando.
            @elseif($delante === 1)
                Ahora mismo hay una solicitud por delante de la tuya.
            @elseif($delante > 1)
                Ahora mismo hay {{ $delante }} solicitudes por delante de la tuya.
            @endif
        </p>
    </td></tr>
    @endunless
    <tr><td style="padding:0 32px 28px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FEF3C7;border:2px solid #92400E;">
            <tr><td style="padding:20px 22px;">
                <p style="margin:0 0 10px;font-size:18px;line-height:1.35;font-weight:bold;color:#92400E;">Imprescindible: revisa todo el material antes de usarlo</p>
                <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#374151;">El contenido lo redacta una inteligencia artificial y <strong style="color:#111827;">puede contener errores</strong>. Es un borrador de trabajo: un docente debe comprobarlo por completo antes de entregarlo al alumnado.</p>
                <ul style="margin:0;padding:0 0 0 20px;font-size:14px;line-height:1.6;color:#374151;">
                    <li style="margin-bottom:6px;"><strong>Lee los comentarios del documento.</strong> Señalan errores que se han detectado y no se han podido corregir.</li>
                    <li style="margin-bottom:6px;"><strong>No te quedes solo en los comentarios.</strong> Puede haber otros errores sin señalar.</li>
                    <li><strong>Comprueba sobre todo</strong> los datos, las cifras, la normativa citada y las actividades propuestas.</li>
                </ul>
            </td></tr>
        </table>
    </td></tr>
    <tr><td style="padding:0 32px 32px;">
        <a href="{{ $enlace }}" style="display:inline-block;background:#1D5B79;color:#FFFFFF;text-decoration:none;font-size:15px;font-weight:bold;padding:12px 22px;">{{ $terminada ? 'Descargar desde RedFPE' : 'Ver el estado en RedFPE' }}</a>
        <p style="margin:10px 0 0;font-size:13px;color:#6B7280;">Tendrás que iniciar sesión con tu cuenta.</p>
    </td></tr>
    <tr><td style="padding:18px 32px;background:#F1F2EE;border-top:1px solid #E5E7EB;font-size:12px;line-height:1.6;color:#6B7280;">
        Recibes este correo porque se ha solicitado material didáctico desde tu cuenta de <a href="{{ url('/') }}" style="color:#1D5B79;">redfpe.es</a>. Se ha enviado de forma automática.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
