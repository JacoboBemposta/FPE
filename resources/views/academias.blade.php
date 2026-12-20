@extends('layouts.app')

@section('title', 'Para Academias — RedFPE')

@section('content')

<!-- Cabecera Editorial -->
<section class="rf-subhero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="rf-eyebrow">
                    <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                    Centros de Formación Acreditados
                </span>
                <h1 class="rf-subhero-title">Gestión académica y conexión directa con docentes para tu academia</h1>
                <p class="rf-subhero-lead mb-4">
                    Organiza tu oferta de Certificados de Profesionalidad, coordina el calendario modular, registra calificaciones y localiza formadores habilitados en tu provincia.
                    <strong class="text-dark">Actualmente gratuita para todas las academias.</strong>
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @auth
                        @if(Auth::user()->rol === 'academia')
                            <a href="{{ route('academia.miscursos') }}" class="btn btn-primary btn-lg">
                                Ir a mi Panel de Academia <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                            </a>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                                Crear cuenta de Academia
                            </a>
                        @endif
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                            Registrar academia gratis
                        </a>
                        <a href="#faqAccordion" class="btn btn-secondary btn-lg">
                            Preguntas frecuentes
                        </a>
                    @endauth
                </div>
            </div>
            <div class="col-lg-5">
                <div class="rf-panel-brand">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="rf-eyebrow text-white-50">Condiciones actuales</span>
                        <span class="rf-status-badge rf-status-success">Sin coste</span>
                    </div>
                    <h2 class="h4 mb-2">Acceso completo sin suscripción</h2>
                    <p class="small mb-4" style="color: #CBD5E1;">
                        Todas las herramientas operativas disponibles desde el primer día para centros formativos registrados.
                    </p>
                    <ul class="rf-check-list mb-4">
                        <li><i class="fas fa-check"></i><span>Programación ilimitada de cursos y módulos</span></li>
                        <li><i class="fas fa-check"></i><span>Acceso directo al directorio de docentes por código</span></li>
                        <li><i class="fas fa-check"></i><span>Control de participantes y actas de calificación</span></li>
                        <li><i class="fas fa-check"></i><span>Recepción directa de consultas de alumnado local</span></li>
                    </ul>
                    <div class="p-2 px-3 rounded small" style="background: rgba(255,255,255,0.07); color: #CBD5E1; font-size: 0.78rem;">
                        <i class="fas fa-circle-info me-1 text-info"></i>
                        Si en el futuro se habilitan funciones premium opcionales, las academias registradas disfrutarán de condiciones preferentes de transición.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Beneficios Principales -->
<section class="rf-section-white">
    <div class="container">
        <div class="rf-section-header">
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Ventajas operativas</span>
            <h2 class="rf-section-title">¿Por qué gestionar tus convocatorias en RedFPE?</h2>
            <p class="rf-section-desc">Herramientas pensadas específicamente para la operativa diaria de la Formación Profesional para el Empleo.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Selección directa de docentes</h3>
                    </div>
                    <p class="text-muted small mb-3">
                        Localiza formadores disponibles en tu provincia que ya tienen asignados los certificados que necesitas impartir.
                    </p>
                    <ul class="rf-check-list">
                        <li><i class="fas fa-check"></i><span>Filtro por código oficial, nombre y provincia</span></li>
                        <li><i class="fas fa-check"></i><span>Consulta de especialidades declaradas</span></li>
                        <li><i class="fas fa-check"></i><span>Contacto directo por correo sin intermediarios</span></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Planificación curricular ordenada</h3>
                    </div>
                    <p class="text-muted small mb-3">
                        Administra tus cursos sobre el catálogo oficial de Familias Profesionales con su estructura real de módulos y unidades.
                    </p>
                    <ul class="rf-check-list">
                        <li><i class="fas fa-check"></i><span>Fechas de inicio, fin y exámenes por unidad</span></li>
                        <li><i class="fas fa-check"></i><span>Gestión de hasta 25 participantes y docente</span></li>
                        <li><i class="fas fa-check"></i><span>Archivo y restauración de cursos finalizados</span></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-4 col-md-12">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Visibilidad ante alumnado local</h3>
                    </div>
                    <p class="text-muted small mb-3">
                        Tus acciones formativas programadas aparecen automáticamente en el buscador gratuito para estudiantes de tu municipio.
                    </p>
                    <ul class="rf-check-list">
                        <li><i class="fas fa-check"></i><span>Presencia por municipio, provincia y familia</span></li>
                        <li><i class="fas fa-check"></i><span>Solicitudes de información directas a tu centro</span></li>
                        <li><i class="fas fa-check"></i><span>Sin comisiones por alumno matriculado</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Funcionalidades en detalle y evolución -->
<section class="rf-section-canvas">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-6">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Herramientas del panel</span>
                <h2 class="rf-section-title mb-3">Funcionalidades clave para tu centro</h2>
                <p class="text-muted mb-4">Despliega cada bloque para conocer cómo se estructura el espacio de trabajo de Academia.</p>

                <div class="accordion rf-accordion" id="featuresAccordion">
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#feature1">
                                Asignación y calendario de cursos
                            </button>
                        </h3>
                        <div id="feature1" class="accordion-collapse collapse show" data-bs-parent="#featuresAccordion">
                            <div class="accordion-body">
                                Selecciona cualquier Certificado de Profesionalidad del catálogo, define municipio, provincia y fechas generales, y detalla el cronograma de cada módulo o unidad formativa.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#feature2">
                                Directorio de docentes habilitados
                            </button>
                        </h3>
                        <div id="feature2" class="accordion-collapse collapse" data-bs-parent="#featuresAccordion">
                            <div class="accordion-body">
                                Filtra profesionales registrados por código de certificado, denominación del curso, nombre del formador o provincia y envíales propuestas docentes directamente desde la plataforma.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#feature3">
                                Registro de participantes y calificaciones
                            </button>
                        </h3>
                        <div id="feature3" class="accordion-collapse collapse" data-bs-parent="#featuresAccordion">
                            <div class="accordion-body">
                                Incorpora a los alumnos matriculados y al docente asignado con protección de datos personales, y gestiona la matriz de notas con guardado automático por unidad formativa.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#feature4">
                                Recepción de candidaturas y consultas
                            </button>
                        </h3>
                        <div id="feature4" class="accordion-collapse collapse" data-bs-parent="#featuresAccordion">
                            <div class="accordion-body">
                                Recibe en tu correo institucional tanto las candidaturas con CV de docentes interesados en tus próximos cursos como las solicitudes de plaza del alumnado.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Hoja de ruta</span>
                <h2 class="rf-section-title mb-3">Evolución prevista de la plataforma</h2>
                <p class="text-muted mb-4">Líneas de mejora en estudio para ampliar las capacidades administrativas de los centros asociados.</p>

                <div class="d-flex flex-column gap-3">
                    <div class="rf-panel">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h3 class="h6 fw-bold mb-0">Analíticas de ocupación y demanda</h3>
                            <span class="rf-status-badge rf-status-neutral">En estudio</span>
                        </div>
                        <p class="text-muted small mb-0">
                            Indicadores sobre demanda territorial de certificados, seguimiento de convocatorias y métricas de interés por familia profesional.
                        </p>
                    </div>

                    <div class="rf-panel">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h3 class="h6 fw-bold mb-0">Gestión administrativa avanzada</h3>
                            <span class="rf-status-badge rf-status-neutral">En estudio</span>
                        </div>
                        <p class="text-muted small mb-0">
                            Automatización documental complementaria e informes exportables para el seguimiento interno de acciones formativas.
                        </p>
                    </div>

                    <div class="rf-panel">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h3 class="h6 fw-bold mb-0">Asistencia técnica prioritaria</h3>
                            <span class="rf-status-badge rf-status-neutral">En estudio</span>
                        </div>
                        <p class="text-muted small mb-0">
                            Canales dedicados de acompañamiento para centros con alto volumen anual de programación formativa.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Preguntas Frecuentes -->
<section class="rf-section-white" style="border-bottom: none;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="text-center mb-4">
                    <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Resolución de dudas</span>
                    <h2 class="rf-section-title">Preguntas frecuentes para Academias</h2>
                </div>

                <div class="accordion rf-accordion mb-5" id="faqAccordion">
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                ¿Es gratuita actualmente para las academias?
                            </button>
                        </h3>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Sí, RedFPE es completamente gratuita en su versión actual tanto para academias como para docentes. No existen comisiones por contratación ni costes ocultos.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                ¿Cómo se vinculan los Certificados de Profesionalidad con los docentes?
                            </button>
                        </h3>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Los formadores asignan en su panel los certificados del repertorio oficial que están habilitados para impartir y su provincia. Tu academia puede filtrarlos por código o curso y escribirles directamente.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                ¿Qué ocurrirá si en el futuro se activan planes de suscripción?
                            </button>
                        </h3>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Cualquier cambio futuro se comunicará con antelación transparente, ofreciendo un periodo amplio de transición y condiciones preferentes a las academias ya registradas.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                ¿Quién valida la acreditación documental del docente?
                            </button>
                        </h3>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                RedFPE facilita el contacto directo inicial según las especialidades declaradas, correspondiendo a cada academia verificar la documentación acreditativa y realizar el proceso de selección conforme a la normativa aplicable.
                            </div>
                        </div>
                    </div>
                </div>

                <div id="contacto" class="rf-cta-band">
                    <div>
                        <h2>Incorpora tu centro a RedFPE</h2>
                        <p>Registra tu academia sin coste y comienza a publicar tus próximas acciones formativas en minutos.</p>
                    </div>
                    <div>
                        @auth
                            @if(Auth::user()->rol === 'academia')
                                <a href="{{ route('academia.miscursos') }}" class="btn rf-btn-light btn-lg">Ir a mi Panel</a>
                            @else
                                <a href="{{ route('register') }}" class="btn rf-btn-light btn-lg">Crear cuenta</a>
                            @endif
                        @else
                            <a href="{{ route('register') }}" class="btn rf-btn-light btn-lg">Registrarme gratis</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
