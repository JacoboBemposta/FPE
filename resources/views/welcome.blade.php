@extends('layouts.app')

@section('content')

<!-- 1. Hero Editorial Asimétrico -->
<section class="rf-home-hero">
    @includeWhen(config('tema.navidad_hasta') && now('Europe/Madrid')->toDateString() < config('tema.navidad_hasta'), 'partials.navidad-cielo')
    <div class="container">
        <div class="row align-items-center g-5">
            <!-- Columna Editorial Principal -->
            <div class="col-lg-7">
                <span class="rf-eyebrow">
                    <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                    Certificados de Profesionalidad · FPE
                </span>

                @if(config('tema.navidad_hasta') && now('Europe/Madrid')->toDateString() < config('tema.navidad_hasta'))
                    <p class="rf-navidad-saludo">Felices fiestas de parte de RedFPE</p>
                @endif

                <h1 class="rf-hero-title">
                    El punto de encuentro entre <span>centros de formación, docentes y alumnado</span>.
                </h1>

                <p class="rf-hero-lead">
                    RedFPE conecta en un entorno estructurado la programación académica de las academias, la disponibilidad de formadores acreditados y la búsqueda local de cursos oficiales para el empleo.
                </p>

                <div class="rf-hero-actions">
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                            Crear cuenta gratuita
                            <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                        </a>
                        <a href="#roles" class="btn btn-secondary btn-lg">
                            Explorar espacios por perfil
                        </a>
                    @else
                        @if(Auth::user()->rol === 'academia')
                            <a href="{{ route('academia.miscursos') }}" class="btn btn-primary btn-lg">
                                Ir a mi Panel de Academia
                                <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                            </a>
                        @elseif(Auth::user()->rol === 'profesor')
                            <a href="{{ route('profesor.miscursos') }}" class="btn btn-primary btn-lg">
                                Ir a mi Panel Docente
                                <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                            </a>
                        @elseif(Auth::user()->rol === 'alumno')
                            <a href="{{ route('alumno.index') }}" class="btn btn-primary btn-lg">
                                Explorar Cursos Disponibles
                                <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                            </a>
                        @elseif(Auth::user()->rol === 'admin')
                            <a href="{{ route('admin.panel') }}" class="btn btn-primary btn-lg">
                                Ir al Panel de Administración
                                <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                            </a>
                        @endif
                        <a href="#roles" class="btn btn-secondary btn-lg">
                            Ver perfiles de la red
                        </a>
                    @endguest
                </div>

                <div class="rf-hero-pillars">
                    <div>
                        <span class="rf-hero-pillar-label">Estructura Oficial</span>
                        <span class="rf-hero-pillar-val">Familias, módulos y unidades formativas</span>
                    </div>
                    <div>
                        <span class="rf-hero-pillar-label">Conexión Directa</span>
                        <span class="rf-hero-pillar-val">Sin intermediarios ni comisiones</span>
                    </div>
                    <div>
                        <span class="rf-hero-pillar-label">Compromiso Social</span>
                        <span class="rf-hero-pillar-val">Acceso gratuito siempre para alumnado</span>
                    </div>
                </div>
            </div>

            <!-- Columna Derecha: Muestra Estructural del Ecosistema FPE -->
            <div class="col-lg-5">
                <div class="rf-specimen" aria-label="Vista estructural de convocatorias y perfiles en RedFPE">
                    <div class="rf-specimen-top">
                        <span class="rf-specimen-title">Repertorio FPE · Actividad en red</span>
                        <span class="rf-status-badge rf-status-success">
                            <span style="width:6px;height:6px;border-radius:50%;background:#166534;display:inline-block;"></span>
                            Operativo
                        </span>
                    </div>

                    <div class="rf-specimen-row">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="rf-code">ADGD0108</span>
                            <span class="rf-status-badge rf-status-neutral">Nivel 3 · 630 h</span>
                        </div>
                        <div class="rf-specimen-course">
                            Gestión contable y gestión administrativa para auditoría
                        </div>
                        <div class="rf-specimen-meta">
                            <span><i class="fas fa-landmark me-1"></i>Academia</span>
                            <span>·</span>
                            <span>Cronograma modular y actas</span>
                        </div>
                    </div>

                    <div class="rf-specimen-row">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="rf-code">SSCE0110</span>
                            <span class="rf-status-badge rf-status-success">Docente acreditado</span>
                        </div>
                        <div class="rf-specimen-course">
                            Docencia de la formación profesional para el empleo
                        </div>
                        <div class="rf-specimen-meta">
                            <span><i class="fas fa-chalkboard-teacher me-1"></i>Docente</span>
                            <span>·</span>
                            <span>Candidatura directa por provincia</span>
                        </div>
                    </div>

                    <div class="rf-specimen-row">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="rf-code">IFCD0210</span>
                            <span class="rf-status-badge rf-status-warning">Inscripción abierta</span>
                        </div>
                        <div class="rf-specimen-course">
                            Desarrollo de aplicaciones con tecnologías web
                        </div>
                        <div class="rf-specimen-meta">
                            <span><i class="fas fa-user-graduate me-1"></i>Alumnado</span>
                            <span>·</span>
                            <span>Consulta por municipio sin coste</span>
                        </div>
                    </div>

                    <div class="rf-specimen-footer">
                        <span>Catálogo nacional por Familias Profesionales</span>
                        <a href="{{ asset('pdfs/certificados.html') }}" target="_blank" rel="noopener" class="text-white text-decoration-underline fw-semibold">
                            Ver catálogo ↗
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Matriz Editorial de Espacios por Perfil -->
<section id="roles" class="rf-section-white">
    <div class="container">
        <div class="rf-section-header">
            <span class="rf-eyebrow">
                <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                Espacios de trabajo
            </span>
            <h2 class="rf-section-title">Un entorno adaptado a cada perfil formativo</h2>
            <p class="rf-section-desc">
                Selecciona tu ámbito de actividad para acceder a las herramientas de planificación académica, búsqueda de empleo docente o consulta de cursos en tu localidad.
            </p>
        </div>

        <div class="rf-roles-matrix">
            <!-- Columna: Academias -->
            <article class="rf-role-col">
                <div class="rf-role-top">
                    <span class="rf-role-tag">Centros Formativos</span>
                </div>

                <h3 class="rf-role-title">Academias</h3>
                <p class="rf-role-summary">
                    Organiza tu oferta de Certificados de Profesionalidad, coordina el calendario de unidades formativas y localiza docentes cualificados.
                </p>

                <ul class="rf-role-list">
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Asignación de cursos oficiales con desglose de módulos, unidades y fechas de examen.</span>
                    </li>
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Gestión de participantes (hasta 25 plazas por curso) y registro ágil de calificaciones.</span>
                    </li>
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Buscador directo de docentes disponibles filtrados por código de certificado y provincia.</span>
                    </li>
                </ul>

                <div class="rf-role-actions">
                    @auth
                        @if(Auth::user()->rol === 'academia')
                            <a href="{{ route('academia.miscursos') }}" class="btn btn-primary btn-sm">
                                Acceder al Panel
                            </a>
                        @else
                            <button type="button" class="btn btn-secondary btn-sm" disabled title="Tu cuenta actual tiene otro rol asignado">
                                <i class="fas fa-lock" style="font-size: 0.72rem;"></i>Solo Academias
                            </button>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-sm">
                            Iniciar sesión
                        </a>
                    @endauth

                    <a href="{{ route('academias') }}" class="rf-link-subtle">
                        Ver detalles <i class="fas fa-arrow-right" style="font-size: 0.72rem;"></i>
                    </a>
                </div>
            </article>

            <!-- Columna: Docentes -->
            <article class="rf-role-col">
                <div class="rf-role-top">
                    <span class="rf-role-tag">Formadores</span>
                </div>

                <h3 class="rf-role-title">Docentes</h3>
                <p class="rf-role-summary">
                    Da visibilidad a las especialidades que estás habilitado para impartir y postúlate directamente ante centros de tu provincia.
                </p>

                <ul class="rf-role-list">
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Configuración de tu cartera de certificados y ámbito geográfico de impartición.</span>
                    </li>
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Consulta de cursos próximos a iniciar con filtro por nivel de cualificación y vacante docente.</span>
                    </li>
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Envío directo de candidatura y currículum al centro responsable sin intermediación.</span>
                    </li>
                </ul>

                <div class="rf-role-actions">
                    @auth
                        @if(Auth::user()->rol === 'profesor')
                            <a href="{{ route('profesor.miscursos') }}" class="btn btn-primary btn-sm">
                                Acceder al Panel
                            </a>
                        @else
                            <button type="button" class="btn btn-secondary btn-sm" disabled title="Tu cuenta actual tiene otro rol asignado">
                                <i class="fas fa-lock" style="font-size: 0.72rem;"></i>Solo Docentes
                            </button>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-sm">
                            Iniciar sesión
                        </a>
                    @endauth

                    <a href="{{ route('docentes') }}" class="rf-link-subtle">
                        Ver detalles <i class="fas fa-arrow-right" style="font-size: 0.72rem;"></i>
                    </a>
                </div>
            </article>

            <!-- Columna: Alumnado -->
            <article class="rf-role-col">
                <div class="rf-role-top">
                    <span class="rf-role-tag">Acceso Gratuito</span>
                </div>

                <h3 class="rf-role-title">Alumnos</h3>
                <p class="rf-role-summary">
                    Localiza convocatorias de Formación Profesional para el Empleo en tu municipio y solicita información directamente a la academia.
                </p>

                <ul class="rf-role-list">
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Búsqueda filtrada por familia profesional, código oficial, academia, provincia y municipio.</span>
                    </li>
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Consulta abierta del repertorio completo de Certificados de Profesionalidad.</span>
                    </li>
                    <li>
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Uso 100 % gratuito de forma permanente, sin publicidad ni rastreo de datos.</span>
                    </li>
                </ul>

                <div class="rf-role-actions">
                    @auth
                        @if(Auth::user()->rol === 'alumno')
                            <a href="{{ route('alumno.index') }}" class="btn btn-primary btn-sm">
                                Explorar Cursos
                            </a>
                        @else
                            <button type="button" class="btn btn-secondary btn-sm" disabled title="Tu cuenta actual tiene otro rol asignado">
                                <i class="fas fa-lock" style="font-size: 0.72rem;"></i>Solo Alumnos
                            </button>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-sm">
                            Iniciar sesión
                        </a>
                    @endauth

                    <a href="{{ route('alumnos') }}" class="rf-link-subtle">
                        Ver detalles <i class="fas fa-arrow-right" style="font-size: 0.72rem;"></i>
                    </a>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- 3. Arquitectura Funcional -->
<section class="rf-section-canvas">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-4">
                <span class="rf-eyebrow">
                    <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                    Criterio operativo
                </span>
                <h2 class="rf-section-title">Diseñada sobre la realidad de la gestión educativa</h2>
                <p class="text-muted mb-4">
                    Creada por profesionales del sector docente para resolver la fragmentación entre centros acreditados, formadores y estudiantes en España.
                </p>
                <a href="{{ route('about') }}" class="rf-link-subtle">
                    Conocer la historia de RedFPE <i class="fas fa-arrow-right" style="font-size: 0.75rem;"></i>
                </a>
            </div>

            <div class="col-lg-8">
                <div class="rf-editorial-list">
                    <div class="rf-editorial-item">
                        <h3>Fidelidad al catálogo oficial de cualificaciones</h3>
                        <p>
                            Cada acción formativa respeta la jerarquía real de Familias Profesionales, códigos de certificado, horas lectivas, módulos y unidades formativas, facilitando la planificación académica diaria.
                        </p>
                    </div>

                    <div class="rf-editorial-item">
                        <h3>Cruce territorial por provincia y municipio</h3>
                        <p>
                            Tanto la búsqueda de docentes como la consulta de cursos para el alumnado priorizan la proximidad geográfica real, conectando oferta y demanda formativa en cada localidad.
                        </p>
                    </div>

                    <div class="rf-editorial-item">
                        <h3>Comunicación directa sin intermediarios</h3>
                        <p>
                            Las academias contactan directamente con los formadores habilitados y reciben consultas del alumnado en su correo institucional, sin comisiones por selección ni procesos opacos.
                        </p>
                    </div>

                    <div class="rf-editorial-item">
                        <h3>Privacidad por diseño y cumplimiento RGPD</h3>
                        <p>
                            Operamos sin cookies de seguimiento publicitario, con protección cifrada de la información académica sensible y herramientas transparentes de gestión y baja de cuenta en cualquier momento.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. Franja Institucional de Cierre -->
<section class="rf-section-white" style="border-bottom: none;">
    <div class="container">
        <div class="rf-cta-band">
            <div>
                <span class="rf-eyebrow text-white-50 mb-2">
                    <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                    Incorporación inmediata
                </span>
                <h2>Empieza a operar hoy en RedFPE</h2>
                <p>
                    Registra tu centro de formación, configura tu perfil docente o consulta convocatorias abiertas en tu provincia en cuestión de minutos.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @guest
                    <a href="{{ route('register') }}" class="btn rf-btn-light btn-lg">
                        Crear cuenta gratuita
                    </a>
                    <a href="{{ route('ayuda') }}" class="btn rf-btn-outline-light btn-lg">
                        Centro de ayuda
                    </a>
                @else
                    <a href="{{ route('ayuda') }}" class="btn rf-btn-light btn-lg">
                        Consultar guías y soporte
                    </a>
                @endguest
            </div>
        </div>
    </div>
</section>

@endsection
