<div align="center">

# RedFPE

### Plataforma digital para la Formación Profesional para el Empleo

Conecta academias, docentes y alumnado en torno a los Certificados de Profesionalidad.

[![Web](https://img.shields.io/badge/Web-redfpe.es-0F2942?style=for-the-badge)](https://redfpe.es)
[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![Python](https://img.shields.io/badge/Python-3-3776AB?style=for-the-badge&logo=python&logoColor=white)](https://www.python.org)
[![Ollama](https://img.shields.io/badge/Ollama-Qwen_4-000000?style=for-the-badge&logo=ollama&logoColor=white)](https://ollama.com)

<img src="docs/screenshots/home.png" alt="Página principal de RedFPE" width="900">

</div>

## Índice

- [El proyecto](#el-proyecto)
- [Funcionalidades](#funcionalidades)
- [Material didáctico con IA](#material-didáctico-con-ia)
- [Arquitectura y tecnologías](#arquitectura-y-tecnologías)
- [Seguridad y privacidad](#seguridad-y-privacidad)
- [Estructura del repositorio](#estructura-del-repositorio)
- [Próximos pasos](#próximos-pasos)
- [Autoría y licencia](#autoría-y-licencia)

## El proyecto

Los centros de formación necesitan docentes acreditados para módulos muy concretos, y los docentes no tienen un canal especializado donde mostrar qué certificados pueden impartir y dónde. RedFPE reúne a ambos, junto con el alumnado, sobre un mismo catálogo oficial de familias profesionales, certificados, módulos y unidades formativas.

```mermaid
flowchart LR
    C[(Catálogo oficial)] --- A[Academias]
    C --- D[Docentes]
    C --- E[Alumnado]
    D -->|candidatura y CV| A
    A -->|contacto y selección| D
    E -->|solicitud de información| A
```

Es un proyecto personal, diseñado y desarrollado íntegramente por **Jacobo Bemposta**, y está en producción en [redfpe.es](https://redfpe.es).

## Funcionalidades

<table>
  <tr>
    <td width="50%" align="center">
      <img src="docs/screenshots/academias.png" alt="Espacio para academias"><br>
      <sub><b>Academias</b> — gestión académica y búsqueda de docentes</sub>
    </td>
    <td width="50%" align="center">
      <img src="docs/screenshots/docentes.png" alt="Espacio para docentes"><br>
      <sub><b>Docentes</b> — cartera de certificados y candidaturas</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <img src="docs/screenshots/alumnos.png" alt="Espacio para alumnado"><br>
      <sub><b>Alumnado</b> — buscador de cursos gratuito</sub>
    </td>
    <td width="50%" align="center">
      <img src="docs/screenshots/login.png" alt="Inicio de sesión"><br>
      <sub><b>Acceso</b> — email + contraseña o Google OAuth 2.0</sub>
    </td>
  </tr>
</table>

**Academias**
- Asignación de Certificados de Profesionalidad con el desglose de sus módulos y unidades formativas.
- Planificación de convocatorias: fechas, municipio y calendario de exámenes por unidad.
- Búsqueda de docentes acreditados por provincia, municipio y certificado, con mensajería integrada.
- Gestión del alumnado, calificaciones por unidad y módulo, y archivo de cursos finalizados.

**Docentes**
- Cartera de certificados que pueden impartir y zona en la que están disponibles.
- Buscador de cursos próximos a iniciar, por nivel, código, ubicación y si ya tienen docente asignado.
- Envío de candidatura y currículum al centro, con aviso de los ya enviados.

**Alumnado**
- Buscador público y gratuito de cursos por familia profesional, centro y localidad.
- Consulta del programa completo y solicitud de información al centro.

**Administración**
- Gestión del catálogo: familias, certificados, módulos y unidades.
- Activación de las suscripciones.
- Panel de estadísticas: visitas a la web, usuarios, material solicitado, ingresos y correos enviados.
- Datos de cada manual generado, por certificado, módulo o unidad: tiempo de trabajo, extensión, programa del BOE cubierto, errores corregidos y comentarios por revisar.
- Solicitud de material didáctico y presentaciones generados con IA.

**Asistente virtual**
- Responde sobre la web y el catálogo sin usar servicios externos de IA. Un modelo local (`bge-m3`) compara la pregunta con ejemplos y elige una respuesta escrita de antemano: **no redacta texto propio**.
- A quien puede pedir material didáctico le dice qué está generado, en curso, pendiente o revisado, la hora de fin aproximada y cómo se genera y se revisa. Los datos salen de las solicitudes y de los borradores; cada persona ve solo lo suyo y el administrador, todo.
- No consulta datos de usuarios, no guarda las preguntas y descarta los mensajes en los que detecta correos, teléfonos o DNI.

## Material didáctico con IA

> **En fase beta.** Solo puede solicitarlo el administrador. Todo lo que genera es un borrador que un docente debe revisar.

La carpeta [`agentes/`](agentes) contiene un sistema en Python que redacta el manual de un certificado, un módulo o una unidad formativa a partir de su programa oficial en el BOE. Después puede convertirlo en una presentación. En el servidor usa un modelo local (Qwen 4). Desde el PC también puede redactar Claude Haiku, con la suscripción de Claude Code y sin claves de API: en ese caso, el encargo y el texto se envían a Anthropic.

### Del botón al documento

```mermaid
flowchart LR
    A[Solicitud en la web] --> Q[(Cola de solicitudes)]
    A -.-> M1[Correo: solicitud recibida]
    Q --> S[Agentes en el servidor]
    S <-->|túnel SSH| P[Qwen 4 en un PC con Ollama]
    S --> Z[Documentos]
    Z --> M2[Correo con el material]
    Z --> B[Copias de seguridad]
```

El servidor no tiene capacidad para ejecutar el modelo, así que lo presta un PC a través de un túnel SSH que solo abre el propio PC. Si se apaga, el trabajo espera y continúa donde estaba. Los detalles están en [`deploy/README.md`](deploy/README.md).

En el servidor no hay ninguna sesión de Claude: con Haiku se redacta en el PC, y la web muestra el avance.

### Cómo trabajan los agentes

```mermaid
flowchart TD
    V[Vigilante] -->|lanza y reanuda| D[Director]
    D --> Z{¿Ya está hecho?}
    Z -->|sí| L[Paquete .zip para el docente]
    Z -->|no| P[Revisor del programa: contrasta el BOE]
    P --> E[Editor: uno por módulo o unidad]
    E -->|un tema| R[Redactor]
    R --> C[Revisor del manual]
    C -->|falta algo del BOE| R
    C --> W[Manual en Word con comentarios]
    W --> B[Visto bueno]
    B --> L
    W -.->|se pide aparte| T[Presentador]
    T --> Q[Revisor de diapositivas]
    Q --> X[Presentación en PowerPoint]
```

| Agente | Función | Usa el modelo |
|---|---|---|
| **Vigilante** | Lanza el trabajo, comprueba que avanza y lo reanuda si se para | No |
| **Director** | Busca si ya está hecho; si no, extrae el programa del BOE y encarga los manuales. Al terminar cada uno, publica sus datos en el panel | No |
| **Revisor del programa** | Contrasta lo extraído con fuentes oficiales y da el visto bueno final | En parte |
| **Editor** | Reparte los conceptos, encarga cada tema, aplica las correcciones y monta el documento | En parte |
| **Redactor** | Escribe un solo tema, sin arrastrar el contexto de los demás | Sí |
| **Revisor del manual** | Comprueba que está todo lo que pide el BOE y busca errores | Sí |
| **Presentador** | Convierte cada tema en diapositivas editables | Sí |
| **Revisor de diapositivas** | Las compara con el manual y comenta lo que no puede corregir | Sí |

### Control de calidad

- **Fiel al programa oficial:** los apartados salen del BOE, y se comprueba cada contenido y cada criterio de evaluación. Si algo sigue faltando, queda un comentario en el documento.
- **Datos contrastados:** hay fichas con información comprobada que prevalece sobre lo que recuerda el modelo.
- **Correcciones justificadas:** solo se cambia lo que se confirma como error. Lo dudoso se deja comentado para el docente.
- **Reglas fijas:** detectan, sin usar el modelo, frases repetidas y porcentajes mal calculados.
- **Reutilización:** un módulo o una unidad ya terminados se aprovechan en otros certificados con el mismo programa oficial.

### Uso desde la línea de órdenes

<details>
<summary>Instalación y ejemplos (Windows, Python 3 y Ollama)</summary>

```powershell
cd agentes
python -m venv .venv
.venv\Scripts\pip install -r requirements.txt
ollama pull qwen4:35b-a3b

# Programa oficial y carpetas de un certificado
.venv\Scripts\python director.py ADGG0508

# Certificado completo, con el vigilante. Si se interrumpe, la misma orden sigue por donde iba
.venv\Scripts\python vigilante.py ADGG0508 --manuales

# Manual de un módulo, o solo un tema en un documento de prueba
.venv\Scripts\python vigilante.py ADGG0508 --manuales --solo MF0973_1
.venv\Scripts\python vigilante.py ADGG0508 --manuales --solo MF0973_1 --temas 5 --prueba

# Presentación de un módulo, con el Word ya corregido
.venv\Scripts\python vigilante.py ADGG0508 --diapositivas --solo MF0973_1
```

- El modelo ocupa unos 36 GB entre memoria RAM y gráfica. Se puede cambiar con `AGENTES_MODELO`, `AGENTES_BUSCADOR` y `AGENTES_REVISOR`.
- **Redactar con Claude Haiku:** con `AGENTES_MOTOR=claude`, en un equipo con Claude Code y la sesión iniciada. `AGENTES_CLAUDE` cambia el modelo. Cada apartado se pide entero, con cuentas, actividad y solución, y se añaden los datos legales comprobados de `agentes/vigente.txt`.
- **Reparto según el consumo:** `python consumo.py 80` mira la suscripción cada minuto y anota en `relevo.txt` quién redacta: Haiku por debajo del 80 % (de la sesión y de la semana), Qwen desde ahí y otra vez Haiku cuando se renueva. Qwen sigue aunque se llegue al 100 %, y el tema que empieza lo termina; Haiku vuelve al empezar un tema nuevo, cuando dos lecturas seguidas confirman que el consumo se ha renovado.
- **Revisión:** Claude Opus revisa y corrige todo antes de publicarlo, lo escriba Haiku o Qwen, mientras el consumo no llegue al 90 %. Desde ahí la revisión espera a que se renueve, y lo redactado espera sin publicarse. Lo que termina Qwen lo corrige Opus directamente: no se vuelve a redactar con Haiku. Estas normas valen para todos los certificados.
- **Cómo lo siguen los agentes:** `AGENTES_RELEVO` debe llevar la ruta completa de ese archivo.
- **Fecha límite:** desde la indicada en `AGENTES_CLAUDE_HASTA` no empieza ningún manual con Claude. Por defecto está vacía: no hay límite.
- Con `AGENTES_REVISION=false` los modelos no revisan los manuales, que tardan menos de la mitad. Se sigue comprobando que tratan todo el programa del BOE, pero hay que revisarlos después.
- Con `AGENTES_COBERTURA=false` tampoco se hace esa comprobación al terminar cada tema. El redactor sigue recibiendo la lista de lo que exige el BOE, y el Word avisa de que falta comprobarlo.
- Los agentes no pasan un corrector ortográfico: los Word salen marcados como texto en español para que los revise el de Word o LibreOffice.
- Las instrucciones de cada agente (`agentes/instrucciones/*.md`) y las fichas de datos (`agentes/fichas/*.md`) se editan sin tocar código. En las instrucciones hay que conservar los huecos entre llaves, como `{contexto}`.

</details>

### Limitaciones conocidas

- **Puede contener errores sin señalar.** Los comentarios ayudan a revisar, pero no sustituyen la revisión del docente.
- **Es lento:** un tema tarda alrededor de una hora en un PC con una gráfica de 8 GB.
- **Pruebas limitadas:** solo se ha probado a fondo con el módulo MF0973_1.
- **Cobertura del catálogo:** se pueden leer del BOE 453 certificados. En algunos, los datos no cuadran o el texto no distingue los temas, y el sistema no los genera hasta que se revisen.
- **Fichas:** muchos apartados aún no tienen una ficha de datos contrastados.

## Arquitectura y tecnologías

| Área | Tecnologías |
|---|---|
| **Aplicación web** | PHP 8.2+, Laravel 12, Blade, Eloquent |
| **Interfaz** | Bootstrap 5.3, Font Awesome, SweetAlert2 y sistema de diseño propio |
| **Datos** | MySQL 8.0 |
| **Integraciones** | Google OAuth 2.0 (Socialite), Stripe Checkout y webhooks |
| **Analítica web** | Cloudflare Web Analytics, sin cookies, consultada desde el panel con su API GraphQL |
| **IA** | Python 3, Ollama, Qwen 4, Claude Haiku (Claude Code), `bge-m3` |
| **Documentos** | `pypdf`, `python-docx`, `python-pptx` |
| **Infraestructura** | Oracle Cloud (Ubuntu, ARM), Nginx, PHP-FPM, systemd, Let's Encrypt |
| **Pruebas** | PHPUnit |

**Sistema de diseño.** La interfaz comparte una única plantilla y un conjunto de variables CSS (`--rf-*`) para colores, tipografía, bordes y sombras, definidas en `css/redfpe.css`. Se adapta a móvil y cuida el contraste y los estados de foco.

**Copias de seguridad.** Cada noche se copian la base de datos, los archivos y el material generado. Se conservan en el servidor, cifradas en la nube y en un equipo local.

## Seguridad y privacidad

| Área | Medidas |
|---|---|
| **Acceso** | Correo verificado o Google OAuth, permisos por rol y comprobación de que cada recurso pertenece a quien lo modifica |
| **Cabeceras HTTP** | Content-Security-Policy, HSTS, X-Frame-Options, X-Content-Type-Options y Referrer-Policy |
| **Mensajería** | El servidor decide el destinatario, hay límites de envío por usuario y cada correo queda registrado |
| **Abuso** | Límite de intentos en el inicio de sesión, el registro y las consultas |
| **Datos personales** | Datos sensibles del alumnado cifrados y eliminación definitiva de la cuenta a petición del usuario |
| **Estadísticas de visitas** | Agregadas y sin cookies; solo en páginas públicas, nunca en los paneles ni en enlaces personales |
| **Pagos** | Stripe Checkout con webhooks firmados; la web no almacena tarjetas |
| **Servidor** | Código y configuración fuera del acceso público, fail2ban y actualizaciones automáticas de seguridad |

## Estructura del repositorio

| Carpeta | Contenido |
|---|---|
| [`app/`](app), [`routes/`](routes), [`resources/`](resources) | Aplicación web en Laravel |
| [`database/`](database) | Migraciones |
| [`agentes/`](agentes) | Agentes de IA, con sus instrucciones y fichas |
| [`deploy/`](deploy) | Instalación, despliegue, servicios y copias de seguridad |
| [`tests/`](tests) | Pruebas automáticas |

## Próximos pasos

- Abrir la generación de material a docentes y academias, siempre con revisión docente.
- Reducir el tiempo de generación y ampliar las fichas de datos contrastados.
- Recomendar docentes según los requisitos de cada certificado.
- Ayudar a planificar el calendario y las horas de cada módulo y unidad.

## Autoría y licencia

Proyecto ideado, desarrollado y mantenido por **Jacobo Bemposta**.

**Todos los derechos reservados.** El repositorio se publica como portafolio y demostración técnica. No se permite su redistribución, modificación ni explotación comercial, total o parcial, sin autorización expresa del autor.
