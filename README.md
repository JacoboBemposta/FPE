<div align="center">

# 🎓 RedFPE — Ecosistema Digital de Formación Profesional para el Empleo

**Conectando Academias, Docentes y Alumnos en toda España a través de la tecnología.**

[![Web Oficial](https://img.shields.io/badge/🌐_Web_Oficial-redfpe.es-4361ee?style=for-the-badge)](https://redfpe.es)
[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![Python](https://img.shields.io/badge/Python-3-3776AB?style=for-the-badge&logo=python&logoColor=white)](https://www.python.org)
[![Agentes de IA](https://img.shields.io/badge/IA-Agentes_locales-8b5cf6?style=for-the-badge)](#-agentes-de-ia-para-material-didáctico-en-desarrollo)
[![Ollama](https://img.shields.io/badge/Ollama-Qwen_4-000000?style=for-the-badge&logo=ollama&logoColor=white)](https://ollama.com)
[![Seguridad](https://img.shields.io/badge/Security-Hardened_&_GDPR-10b981?style=for-the-badge)](https://redfpe.es/privacidad)

---

*Proyecto personal Full-Stack concebido, diseñado y desarrollado íntegramente por **Jacobo Bemposta**. RedFPE nace para eliminar la fragmentación del sector de la Formación Profesional para el Empleo (FPE), ofreciendo una plataforma centralizada, transparente y sin intermediarios para la gestión académica y la búsqueda de talento docente.*

<br>

<img src="docs/screenshots/home.png" alt="Página principal de RedFPE" width="900">

</div>

---

## 📑 Índice

- [¿Qué es RedFPE?](#-qué-es-redfpe)
- [Capturas de pantalla](#-capturas-de-pantalla)
- [Pilares de la plataforma](#-pilares-de-la-plataforma)
- [Sistema de diseño](#-sistema-de-diseño)
- [Seguridad y arquitectura técnica](#-seguridad-y-arquitectura-técnica)
- [Stack tecnológico](#️-stack-tecnológico-e-infraestructura)
- [Agentes de IA para material didáctico](#-agentes-de-ia-para-material-didáctico-en-desarrollo)
- [Roadmap e IA](#-roadmap--evolución-con-inteligencia-artificial)
- [Propiedad intelectual](#-propiedad-intelectual-y-autoría)

---

## 🚀 ¿Qué es RedFPE?

El sector de los **Certificados de Profesionalidad y la Formación Profesional para el Empleo (FPE)** en España se enfrentaba tradicionalmente a procesos lentos y desconectados: los centros de formación tenían dificultades para localizar docentes acreditados para módulos específicos, mientras que los formadores carecían de un canal especializado donde visibilizar su perfil y disponibilidad.

**RedFPE** transforma esta realidad en un **ecosistema digital 360°** donde cada actor educativo cuenta con herramientas diseñadas a medida:

```
   ┌──────────────────────┐         Candidaturas / CV          ┌──────────────────────┐
   │      👨‍🏫 DOCENTES      │ ────────────────────────────────► │     🏛️ ACADEMIAS      │
   │  Acreditan cursos y  │ ◄──────────────────────────────── │  Publican cursos FPE │
   │  buscan vacantes     │       Contacto / Selección         │  y gestionan alumnos │
   └──────────────────────┘                                    └──────────────────────┘
              ▲                                                           ▲
              │                    Catálogo Oficial SEPE                  │
              │                 (Familias · Módulos · UFs)                │
              └───────────────────────────┬───────────────────────────────┘
                                          │
                                          ▼
                               ┌──────────────────────┐
                               │      🎓 ALUMNOS       │
                               │  Exploran oferta y   │
                               │  solicitan plaza     │
                               └──────────────────────┘
```

---

## 📸 Capturas de Pantalla

Cada perfil cuenta con su propia página de presentación y espacio de trabajo:

<table>
  <tr>
    <td width="50%" align="center">
      <img src="docs/screenshots/academias.png" alt="Espacio para academias"><br>
      <sub><b>🏛️ Academias</b> — gestión académica y búsqueda de docentes</sub>
    </td>
    <td width="50%" align="center">
      <img src="docs/screenshots/docentes.png" alt="Espacio para docentes"><br>
      <sub><b>👨‍🏫 Docentes</b> — cartera de certificados y candidaturas</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <img src="docs/screenshots/alumnos.png" alt="Espacio para alumnado"><br>
      <sub><b>🎓 Alumnado</b> — buscador de cursos gratuito</sub>
    </td>
    <td width="50%" align="center">
      <img src="docs/screenshots/login.png" alt="Inicio de sesión"><br>
      <sub><b>🔐 Acceso</b> — email + contraseña o Google OAuth 2.0</sub>
    </td>
  </tr>
</table>

---

## 🌟 Pilares de la Plataforma

### 🏛️ 1. Panel para Academias y Centros de Formación
- **Asignación del Catálogo Oficial**: Selección ágil de Certificados de Profesionalidad organizados por **Familias Profesionales**, con desglose automático de **Módulos Formativos (MF)** y **Unidades Formativas (UF)**.
- **Planificación de Convocatorias**: Configuración de fechas de inicio/fin, municipio, provincia y calendario de exámenes (`Examen 0` y `Examen Final`) por cada unidad formativa.
- **Buscador de Talento Docente**: Acceso directo a profesores que han acreditado los certificados requeridos, con filtros por provincia, municipio, código/nombre de curso y mensajería integrada.
- **Gestión Académica y Libro de Calificaciones**:
  - Alta y edición de alumnado y asignación de docente responsable por curso.
  - Registro interactivo de calificaciones por Unidad Formativa y Módulo con cálculo automático de promedios y estados de superación.
  - Histórico y **archivado inteligente de cursos** finalizados con restauración en un clic.

### 👨‍🏫 2. Panel para Docentes y Formadores
- **Portafolio Docente Especializado**: Configuración de los Certificados de Profesionalidad que el formador está habilitado para impartir, indicando su disponibilidad geográfica.
- **Radar de Oportunidades Laborales**: Buscador avanzado de cursos próximos a iniciar en academias de toda España, con filtros por:
  - Nivel de cualificación profesional (**Nivel 1, 2 y 3**).
  - Estado de vacante (*Con docente asignado* / *Sin docente asignado*).
  - Código oficial, nombre del certificado, provincia y municipio.
- **Postulación Directa con Adjuntos**: Envío de candidatura y Currículum Vitae (`PDF`, `DOC/DOCX`, imagen) directamente al centro formativo, con indicador visual en tiempo real (`CV Enviado`) para evitar duplicidades.

### 🎓 3. Portal para Alumnos
- **Explorador de Oferta Formativa**: Buscador público e intuitivo de cursos activos filtrados por Familia Profesional, centro educativo, provincia y localidad.
- **Transparencia y Contacto Directo**: Visualización del programa formativo completo de cada academia y formulario de solicitud de información directo con el centro.

### 🛡️ 4. Panel de Administración y Control Global
- **Gestión Curricular Completa**: CRUD jerárquico de Familias Profesionales, Certificados de Profesionalidad (con horas y nivel de cualificación), Módulos y Unidades Formativas.
- **Control Dinámico de Monetización**: Interruptor global en tiempo real para activar o desactivar el sistema de suscripciones en toda la plataforma sin necesidad de tocar código.
- **Analítica de Comunicaciones**: Panel estadístico con métricas y gráficos de actividad de correos enviados entre docentes, academias y alumnos, tasas de entrega y auditoría por contexto.

---

## 🎨 Sistema de Diseño

La interfaz se ha rediseñado por completo sobre un **sistema de diseño propio** (`public/css/redfpe.css`), con una dirección visual *editorial institucional*: sobria, legible y pensada para el uso diario en centros de formación.

- **Tokens CSS centralizados** (`--rf-*`): paleta, tipografía, bordes, radios y sombras definidos una sola vez y reutilizados en todas las vistas.
- **Layout maestro único** (`layouts/app.blade.php`) compartido por las páginas públicas, la autenticación y los paneles de academia, docente, alumno y administración.
- **Componentes coherentes**: cabeceras de sección, tarjetas, insignias de estado, formularios y tablas con el mismo lenguaje visual en toda la plataforma.
- **Responsive** y accesible: contraste cuidado, estados de foco visibles y maquetación adaptada a móvil.

---

## 🔒 Seguridad y Arquitectura Técnica

RedFPE está construida sobre **Laravel 12** y **PHP 8.2+**, siguiendo estrictos estándares de seguridad y rendimiento:

| Área | Implementación en RedFPE |
| :--- | :--- |
| **Autenticación Híbrida** | Login tradicional con verificación de email + **Google OAuth 2.0** (`Laravel Socialite`) con selector modal de rol en el primer acceso. |
| **Control de Acceso (RBAC & Anti-IDOR)** | Middleware dedicado (`CheckRole`) y validación estricta de propiedad en cada controlador para garantizar que ninguna academia o docente pueda modificar recursos ajenos. |
| **Cabeceras HTTP Blindadas** | Middleware global `SecurityHeaders` con políticas estrictas de `Content-Security-Policy (CSP)`, `HSTS`, `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy`. |
| **Comunicaciones Seguras** | Motor de envíos auditado (`EnviaEmails`) sobre `Laravel Mail` con validación cruzada de destinatarios (prevención de *Open Relay*) y registro trazable en base de datos. |
| **Cumplimiento GDPR / RGPD** | Derecho al olvido integrado: eliminación permanente e irreversible de cuenta y datos asociados en cascada mediante doble confirmación y verificación de contraseña. |
| **Anti-Spam y Rate Limiting** | El destinatario de cada mensaje se resuelve en servidor (solo usuarios registrados con el rol adecuado), con email verificado obligatorio y límites de envío por usuario (`10/hora`, `30/día`). Throttling en login, registro y endpoints AJAX. |
| **Despliegue Endurecido** | `.htaccess` que bloquea el acceso web a código fuente, `storage/`, configuración, volcados y archivos ocultos; dependencias auditadas con `composer audit` sin vulnerabilidades conocidas. |
| **Pasarela de Pagos** | Integración con **Stripe Checkout** y sincronización mediante **Webhooks firmados** para la gestión automatizada de suscripciones premium. |

---

## 🛠️ Stack Tecnológico e Infraestructura

- **Backend**: PHP 8.2+ · Laravel 12
- **Base de Datos**: MySQL 8.0 / MariaDB (Eloquent ORM + Query Builder optimizado con prevención de consultas N+1)
- **Frontend**: Blade Templates · Bootstrap 5.3 · SASS · Vite · FontAwesome 6 · SweetAlert2
- **Servicios e Integraciones**:
  - **Google Cloud OAuth 2.0** (`laravel/socialite`)
  - **Stripe API & Webhooks** (`stripe/stripe-php`)
- **Asistente virtual (chatbot)**: integrado en la web y sin APIs externas de IA.
  - **Ollama** con el modelo de *embeddings* `bge-m3`, autoalojado en el propio servidor.
  - **Respuestas cerradas**: el modelo no redacta texto; mide el parecido de la pregunta con ejemplos y devuelve una respuesta escrita de antemano, o la rechaza si es ajena a la web.
  - **Consultas al catálogo**: certificados, familias profesionales, módulos, unidades formativas y horas se leen de la base de datos y se muestran en tablas.
  - **Privacidad**: el asistente no consulta datos de alumnos ni de usuarios, no guarda las preguntas y no envía al modelo los mensajes en los que detecta correos, teléfonos o DNI.
- **Agentes de IA** (en desarrollo, se ejecutan en local): Python 3 y **Ollama** con Qwen 4.
  - **Lectura y documentos**: `pypdf`, `python-docx` y `python-pptx`.
  - **Corrector gramatical**: LanguageTool en local, opcional.
- **Optimización en Producción & SEO**:
  - Compilación y minificación de assets estáticos mediante **Vite**.
  - Caché integral de configuración, rutas, eventos y vistas en servidor (`artisan optimize`).
  - Generación dinámica de `sitemap.xml` y `robots.txt` para indexación orgánica.

---

## 🤖 Agentes de IA para material didáctico (en desarrollo)

La carpeta [`agentes/`](agentes) contiene un sistema en Python que prepara el manual de un certificado de profesionalidad a partir de su texto oficial en el BOE. Usa **modelos locales y gratuitos** con [Ollama](https://ollama.com): no envía los textos a ninguna API de IA de pago. Se ejecuta en un PC y **todavía no está conectado a la web**.

```mermaid
flowchart TD
    V[Vigilante] -->|lanza y reanuda| D[Director]
    D --> Z{¿Hay un .zip completo?}
    Z -->|sí| L[Paquete listo para el docente]
    Z -->|no| P[Revisor del programa: contrasta el BOE]
    P --> E[Editor: uno por módulo o unidad]
    E -->|un tema| R[Redactor]
    R --> C[Revisor del manual]
    C -->|falta algo del BOE| R
    C --> W[Manual en Word con comentarios]
    W --> B[Visto bueno y .zip]
    B --> L
    W -.->|se pide aparte, con el Word ya corregido| T[Presentador]
    T --> Q[Revisor de diapositivas]
    Q --> X[Presentación en PowerPoint]
```

| Agente | Qué hace | ¿Usa el modelo? |
|---|---|---|
| **Vigilante** | Lanza el trabajo, comprueba que avanza y lo reanuda si se para | No |
| **Director** | Mira si ya existe el paquete del certificado. Si no, extrae el programa del BOE y encarga los manuales | No |
| **Revisor del programa** | Contrasta lo extraído con fuentes oficiales. Al final comprueba que está todo y da el visto bueno | En parte |
| **Editor** (de módulo o de unidad) | Reparte los conceptos, encarga cada tema, aplica las correcciones y monta el `.docx` | En parte |
| **Redactor** | Escribe un solo tema y desaparece, para no arrastrar contexto de los demás | Sí |
| **Revisor del manual** | Comprueba que está lo que pide el BOE y busca errores | Sí |
| **Presentador** | Convierte cada tema del Word en diapositivas editables | Sí |
| **Revisor de diapositivas** | Las compara con el manual, corrige lo que se confirma y comenta el resto | Sí |

**Cómo se controla la calidad**
- **Todo el temario oficial**: los apartados salen directamente del BOE. Después se comprueba cada contenido y cada criterio de evaluación. Lo que falte se encarga otra vez y, si sigue faltando, queda un comentario en el documento.
- **Información comprobada**: el redactor y el revisor reciben fichas con datos contrastados cuando el apartado tiene una.
- **Una sola revisión**: solo se corrige lo que se confirma como error. Lo dudoso queda en un comentario para el docente.
- **Reglas fijas, sin modelo**: detectan frases repetidas, porcentajes mal calculados y correcciones que no cambian nada.
- **Propuestas de actividad**: cada apartado propone actividades, con orientaciones para que el docente las desarrolle según su grupo.
- **Revisión humana obligatoria**: los manuales y las presentaciones son borradores, llevan un aviso y pueden contener errores.

**Instrucciones y fichas editables, sin tocar código**
- `agentes/instrucciones/*.md`: cómo trabajan el redactor, los revisores y el presentador. Hay que conservar los huecos entre llaves, como `{contexto}`.
- `agentes/fichas/*.md`: datos comprobados que mandan sobre lo que el modelo recuerda. La cabecera indica en qué apartados se usa cada una.

**Puesta en marcha** (Windows, Python 3 y Ollama)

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

El modelo ocupa unos 36 GB entre memoria RAM y gráfica. Se puede cambiar con las variables `AGENTES_MODELO`, `AGENTES_BUSCADOR` y `AGENTES_REVISOR`. El corrector gramatical es opcional: [LanguageTool](https://languagetool.org) y un Java portátil, descomprimidos en `agentes/herramientas/languagetool` y `agentes/herramientas/java`.

**En producción**: el administrador solicita el material desde la portada; un servicio del servidor recoge las solicitudes y ejecuta los agentes, y el modelo lo presta un PC con Ollama mediante una conexión SSH que solo abre él ([detalles](deploy/README.md)).

**Limitaciones actuales**: solo se ha probado a fondo con el módulo MF0973_1; un tema tarda alrededor de una hora en un PC con gráfica de 8 GB; muchos apartados de otros módulos aún no tienen ficha con datos comprobados; algunos decretos del BOE están publicados como imagen y no se pueden leer; y faltan el envío por correo y el acceso para docentes y academias.

---

## 🧠 Roadmap & Evolución con Inteligencia Artificial

El proyecto se encuentra en evolución continua hacia la automatización inteligente de procesos educativos:
- **Matching Inteligente con IA**: Recomendación automática de perfiles docentes según los requisitos técnicos de cada Certificado de Profesionalidad y análisis de CV.
- **Material didáctico bajo demanda**: Botón para docentes y academias que solicite el material de un curso generado por los agentes, siempre con revisión docente.
- **Asistente de Planificación Académica**: Generación y validación asistida de cronogramas formativos y distribución de horas por Módulo y Unidad Formativa.
- **Optimización de Candidaturas**: Herramientas inteligentes para ayudar a docentes y centros a agilizar la validación de acreditaciones.

---

## 📄 Propiedad Intelectual y Autoría

Proyecto personal ideado, desarrollado y mantenido en solitario por **Jacobo Bemposta** — **[RedFPE (redfpe.es)](https://redfpe.es)**.

> ⚠️ **Aviso de Propiedad Intelectual**: Este repositorio se publica con fines de **portafolio de ingeniería y demostración técnica**. El código fuente, diseño y arquitectura de RedFPE son propietarios (**Todos los derechos reservados**). No se permite su clonación, redistribución, modificación ni explotación comercial total o parcial sin autorización expresa del autor.
