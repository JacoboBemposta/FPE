@extends('layouts.app')

@section('title', 'Para Docentes — RedFPE')

@section('content')

<!-- Cabecera Editorial -->
<section class="rf-subhero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="rf-eyebrow">
                    <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                    Profesionales de la Formación
                </span>
                <h1 class="rf-subhero-title">Visibiliza tus especialidades docentes y conecta con academias de tu zona</h1>
                <p class="rf-subhero-lead mb-4">
                    Configura tu cartera de Certificados de Profesionalidad, explora acciones formativas pendientes de inicio y envía tu candidatura directamente a los centros acreditados.
                    <strong class="text-dark">Acceso gratuito en la versión actual.</strong>
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @auth
                        @if(Auth::user()->rol === 'profesor')
                            <a href="{{ route('profesor.miscursos') }}" class="btn btn-primary btn-lg">
                                Ir a mi Panel Docente <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                            </a>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                                Crear perfil de Docente
                            </a>
                        @endif
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                            Crear perfil docente gratis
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
                        <span class="rf-eyebrow text-white-50">Perfil Profesional</span>
                        <span class="rf-status-badge rf-status-success">Sin comisiones</span>
                    </div>
                    <h2 class="h4 mb-2">Contacto directo con centros</h2>
                    <p class="small mb-4" style="color: #CBD5E1;">
                        Sin intermediarios ni tarifas por selección: las academias consultan tu disponibilidad por código y provincia.
                    </p>
                    <ul class="rf-check-list mb-4">
                        <li><i class="fas fa-check"></i><span>Asignación de todos los certificados que impartes</span></li>
                        <li><i class="fas fa-check"></i><span>Consulta de cursos que aún no han iniciado</span></li>
                        <li><i class="fas fa-check"></i><span>Filtro por vacante docente, nivel y municipio</span></li>
                        <li><i class="fas fa-check"></i><span>Envío directo de candidatura con currículum adjunto</span></li>
                    </ul>
                    <div class="p-2 px-3 rounded small" style="background: rgba(255,255,255,0.07); color: #CBD5E1; font-size: 0.78rem;">
                        <i class="fas fa-circle-info me-1 text-info"></i>
                        Incluso si en el futuro se incorporan funciones premium opcionales, tu perfil docente seguirá siendo visible para recibir ofertas de academias.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Beneficios para Docentes -->
<section class="rf-section-white">
    <div class="container">
        <div class="rf-section-header">
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Oportunidades docentes</span>
            <h2 class="rf-section-title">Herramientas pensadas para formadores de FPE</h2>
            <p class="rf-section-desc">Tanto si cuentas con amplia trayectoria como si acabas de obtener tu habilitación docente.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Cartera de Certificados</h3>
                    </div>
                    <p class="text-muted small mb-3">
                        Vincula a tu cuenta los códigos oficiales del catálogo nacional que estás cualificado para impartir.
                    </p>
                    <ul class="rf-check-list">
                        <li><i class="fas fa-check"></i><span>Búsqueda ágil por familia profesional o código</span></li>
                        <li><i class="fas fa-check"></i><span>Indicación de provincia de disponibilidad</span></li>
                        <li><i class="fas fa-check"></i><span>Actualización libre en cualquier momento</span></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Explorador de Convocatorias</h3>
                    </div>
                    <p class="text-muted small mb-3">
                        Consulta los cursos programados por las academias antes de su fecha de inicio para detectar vacantes reales.
                    </p>
                    <ul class="rf-check-list">
                        <li><i class="fas fa-check"></i><span>Filtro específico de cursos sin docente asignado</span></li>
                        <li><i class="fas fa-check"></i><span>Segmentación por Nivel 1, 2 o 3 de cualificación</span></li>
                        <li><i class="fas fa-check"></i><span>Búsqueda por provincia y municipio concreto</span></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-4 col-md-12">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Candidatura Directa con CV</h3>
                    </div>
                    <p class="text-muted small mb-3">
                        Postúlate en un paso enviando tu presentación y tu currículum directamente al responsable del centro formativo.
                    </p>
                    <ul class="rf-check-list">
                        <li><i class="fas fa-check"></i><span>Plantilla profesional preconfigurada con los datos del curso</span></li>
                        <li><i class="fas fa-check"></i><span>Adjunto directo de CV en PDF o Word</span></li>
                        <li><i class="fas fa-check"></i><span>Trato transparente entre profesional y academia</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Flujo de Trabajo y Funcionalidades -->
<section class="rf-section-canvas">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-6">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Proceso operativo</span>
                <h2 class="rf-section-title mb-3">Cómo empezar a trabajar con RedFPE</h2>
                <p class="text-muted mb-4">Un flujo directo orientado a resultados, sin formularios interminables.</p>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="rf-panel">
                            <div class="rf-panel-head-center">
                                <h3>Registro como Docente</h3>
                            </div>
                            <p class="text-muted small mb-0">
                                Crea tu cuenta gratuita mediante correo electrónico o acceso rápido con Google seleccionando el perfil Docente.
                            </p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="rf-panel">
                            <div class="rf-panel-head-center">
                                <h3>Asignación de Cursos</h3>
                            </div>
                            <p class="text-muted small mb-0">
                                Añade desde el catálogo los Certificados de Profesionalidad que puedes impartir e indica tu provincia.
                            </p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="rf-panel">
                            <div class="rf-panel-head-center">
                                <h3>Búsqueda de Vacantes</h3>
                            </div>
                            <p class="text-muted small mb-0">
                                Revisa las acciones formativas próximas a comenzar y localiza aquellas pendientes de asignar formador.
                            </p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="rf-panel">
                            <div class="rf-panel-head-center">
                                <h3>Envío de Candidatura</h3>
                            </div>
                            <p class="text-muted small mb-0">
                                Remite tu mensaje y CV al centro o recibe directamente las propuestas de academias que busquen tu perfil.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Detalle funcional</span>
                <h2 class="rf-section-title mb-3">Qué incluye tu panel docente</h2>
                <p class="text-muted mb-4">Todo centralizado en una interfaz clara desde ordenador, tablet o móvil.</p>

                <div class="accordion rf-accordion" id="featuresAccordion">
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#feature1">
                                Gestión de especialidades formativas
                            </button>
                        </h3>
                        <div id="feature1" class="accordion-collapse collapse show" data-bs-parent="#featuresAccordion">
                            <div class="accordion-body">
                                Mantén actualizado el listado de certificados que impartes con información de código, familia profesional, horas lectivas y ámbito provincial.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#feature2">
                                Buscador avanzado de academias y cursos
                            </button>
                        </h3>
                        <div id="feature2" class="accordion-collapse collapse" data-bs-parent="#featuresAccordion">
                            <div class="accordion-body">
                                Filtra convocatorias activas por código oficial, nombre del curso, nivel de cualificación, estado de asignación docente, provincia y municipio.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#feature3">
                                Postulación directa con documentación
                            </button>
                        </h3>
                        <div id="feature3" class="accordion-collapse collapse" data-bs-parent="#featuresAccordion">
                            <div class="accordion-body">
                                Presenta tu candidatura adjuntando tu currículum actualizado (PDF, DOC o DOCX hasta 10 MB) con entrega directa a la academia convocante.
                            </div>
                        </div>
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
                    <h2 class="rf-section-title">Preguntas frecuentes para Docentes</h2>
                </div>

                <div class="accordion rf-accordion mb-5" id="faqAccordion">
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                ¿Tiene algún coste registrarse o postularse a cursos?
                            </button>
                        </h3>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                No. En la versión actual RedFPE es totalmente gratuita para los docentes, sin suscripciones ni comisiones por contratación.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                ¿Cómo me encuentran las academias?
                            </button>
                        </h3>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Al asignar en tu panel los Certificados de Profesionalidad que puedes impartir y tu provincia, tu perfil aparece en el buscador de docentes de las academias para esas especialidades concretas.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                ¿Seguiré recibiendo ofertas si en el futuro existen planes de pago?
                            </button>
                        </h3>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Sí. Los docentes registrados mantendrán su perfil visible para seguir recibiendo propuestas docentes por parte de las academias.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                ¿Debo subir mis títulos a la plataforma?
                            </button>
                        </h3>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                No almacenamos tus títulos oficiales en servidores públicos: adjuntas tu CV únicamente cuando decides postularte a una academia concreta, siendo el centro quien valida los requisitos acreditativos.
                            </div>
                        </div>
                    </div>
                </div>

                <div id="contacto" class="rf-cta-band">
                    <div>
                        <h2>Activa hoy tu perfil docente</h2>
                        <p>Configura tus especialidades en pocos minutos y conecta con centros de formación de tu provincia.</p>
                    </div>
                    <div>
                        @auth
                            @if(Auth::user()->rol === 'profesor')
                                <a href="{{ route('profesor.miscursos') }}" class="btn rf-btn-light btn-lg">Ir a mi Panel</a>
                            @else
                                <a href="{{ route('register') }}" class="btn rf-btn-light btn-lg">Crear perfil</a>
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
