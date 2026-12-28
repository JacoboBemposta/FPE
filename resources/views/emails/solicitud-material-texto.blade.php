{!! $terminada ? 'TU MATERIAL YA ESTÁ DISPONIBLE' : 'HEMOS RECIBIDO TU SOLICITUD' !!}

Hola{!! $nombre ? ", {$nombre}" : '' !!}:

@if($terminada)
Hemos terminado de generar lo que nos pediste.{!! $adjuntos ? ' Lo encontrarás adjunto a este correo.' : ' Puedes descargarlo en el enlace de más abajo.' !!}
@else
Tu solicitud está registrada. Cuando esté completa, recibirás {!! $presentacion ? 'la presentación' : 'el material' !!} en este mismo correo. No tienes que hacer nada más.
@endif

Documento: {!! $tipo !!}
Certificado: {!! $certificado !!}
Contenido: {!! $contenido !!}

@unless($terminada)
¿CUÁNTO TARDARÁ?
Puede tardar más de 24 horas. Depende de la disponibilidad del sistema, de la extensión del contenido y de los cursos solicitados antes, que se redactan por orden de llegada.
@if($en_curso)
Tu solicitud ya se está redactando.
@elseif($delante > 0)
Solicitudes por delante de la tuya: {!! $delante !!}
@endif

@endunless
IMPRESCINDIBLE: REVISA TODO EL MATERIAL ANTES DE USARLO
El contenido lo redacta una inteligencia artificial y puede contener errores. Es un borrador de trabajo: un docente debe comprobarlo por completo antes de entregarlo al alumnado.
- Lee los comentarios del documento. Señalan errores que se han detectado y no se han podido corregir.
- No te quedes solo en los comentarios. Puede haber otros errores sin señalar.
- Comprueba sobre todo los datos, las cifras, la normativa citada y las actividades propuestas.

{!! $terminada ? 'Descargar' : 'Ver el estado' !!}: {!! $enlace !!}
