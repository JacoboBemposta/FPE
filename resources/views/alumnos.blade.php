@extends('layouts.app')

@section('title', 'Para Alumnos — RedFPE')

@section('content')

<!-- Cabecera Editorial -->
<section class="rf-subhero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="rf-eyebrow">
                    <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                    Alumnado · Compromiso Permanente
                </span>
                <h1 class="rf-subhero-title">Formación oficial para el empleo en tu localidad, siempre gratuita para el alumnado</h1>
                <p class="rf-subhero-lead mb-4">
                    Explora los Certificados de Profesionalidad programados por academias acreditadas, filtra por municipio o familia profesional y solicita información de matrícula sin intermediarios ni costes.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @guest
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
                            Crear cuenta gratuita
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-secondary btn-lg">
                            Iniciar sesión
                        </a>
                    @else
                        @if(Auth::user()->rol === 'alumno')
                            <a href="{{ route('alumno.index') }}" class="btn btn-primary btn-lg">
                                Explorar cursos disponibles <i class="fas fa-arrow-right ms-1" style="font-size: 0.8rem;"></i>
                            </a>
                        @else
                            <a href="{{ url('/') }}" class="btn btn-primary btn-lg">
                                Volver al inicio
                            </a>
                        @endif
                    @endguest
                </div>
            </div>
            <div class="col-lg-5">
                <div class="rf-panel-brand">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="rf-eyebrow text-white-50">Acceso Alumnado</span>
                        <span class="rf-status-badge rf-status-success">100 % Gratuito</span>
                    </div>
                    <h2 class="h4 mb-2">Sin suscripciones ni tarjeta</h2>
                    <p class="small mb-4" style="color: #CBD5E1;">
                        El acceso de los estudiantes al buscador de cursos y al contacto con los centros es y será siempre gratuito en RedFPE.
                    </p>
                    <ul class="rf-check-list mb-0">
                        <li><i class="fas fa-check"></i><span>Consulta ilimitada de convocatorias en toda España</span></li>
                        <li><i class="fas fa-check"></i><span>Acceso abierto al catálogo completo de certificados</span></li>
                        <li><i class="fas fa-check"></i><span>Contacto directo con la academia que imparte el curso</span></li>
                        <li><i class="fas fa-check"></i><span>Privacidad garantizada sin cookies publicitarias</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Beneficios para el Alumnado -->
<section class="rf-section-white">
    <div class="container">
        <div class="rf-section-header">
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Búsqueda formativa</span>
            <h2 class="rf-section-title">Todo lo necesario para elegir tu próxima formación</h2>
            <p class="rf-section-desc">Información clara, estructurada y orientada a la empleabilidad real.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Búsqueda por Localidad</h3>
                    </div>
                    <p class="text-muted small mb-0">
                        Filtra cursos disponibles por provincia, municipio, academia, código oficial o Familia Profesional para encontrar opciones reales cerca de ti.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Certificados Oficiales</h3>
                    </div>
                    <p class="text-muted small mb-0">
                        Consulta el repertorio oficial de Certificados de Profesionalidad con su nivel, cualificación y duración para orientar tu itinerario laboral.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Contacto Directo</h3>
                    </div>
                    <p class="text-muted small mb-0">
                        Envía tu solicitud de información directamente al centro formativo con los datos del curso precompletados para agilizar tu inscripción.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Compromiso de Gratuidad y Privacidad -->
<section class="rf-section-canvas">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-6">
                <div class="rf-panel">
                    <span class="rf-eyebrow mb-2"><span class="rf-eyebrow-dot"></span>Modelo abierto</span>
                    <h2 class="h4 fw-bold mb-3">¿Por qué es siempre gratuita para alumnos?</h2>
                    <ul class="rf-check-list">
                        <li>
                            <i class="fas fa-check"></i>
                            <div>
                                <strong class="text-dark d-block">Acceso equitativo a la formación</strong>
                                <span>Eliminamos cualquier barrera económica en la búsqueda de cursos oficiales para el empleo.</span>
                            </div>
                        </li>
                        <li>
                            <i class="fas fa-check"></i>
                            <div>
                                <strong class="text-dark d-block">Sostenibilidad institucional</strong>
                                <span>La red se sostiene a través de los servicios profesionales dirigidos a centros y gestión académica.</span>
                            </div>
                        </li>
                        <li>
                            <i class="fas fa-check"></i>
                            <div>
                                <strong class="text-dark d-block">Sin costes ni datos bancarios</strong>
                                <span>Jamás te solicitaremos medios de pago para registrarte ni para contactar con academias.</span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="rf-panel">
                    <span class="rf-eyebrow mb-2"><span class="rf-eyebrow-dot"></span>Protección RGPD</span>
                    <h2 class="h4 fw-bold mb-3">Privacidad y seguridad de tus datos</h2>
                    <p class="text-muted small mb-3">
                        No comercializamos tus datos personales con terceros ni utilizamos rastreadores publicitarios. Tú decides en todo momento con qué academia contactar.
                    </p>
                    <div class="alert alert-info mb-0">
                        <div class="small">
                            <strong>Compromiso permanente:</strong> La gratuidad para el perfil de Alumno forma parte de los principios fundacionales de RedFPE.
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
                    <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Dudas habituales</span>
                    <h2 class="rf-section-title">Preguntas frecuentes para Alumnos</h2>
                </div>

                <div class="accordion rf-accordion mb-5" id="faqAccordion">
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                ¿Realmente es gratis para siempre?
                            </button>
                        </h3>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Sí. Los alumnos siempre tendrán acceso gratuito a RedFPE para consultar convocatorias y ponerse en contacto con las academias que imparten la formación.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                ¿Necesito tarjeta bancaria para registrarme?
                            </button>
                        </h3>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                No. El registro como alumno únicamente requiere tu nombre y correo electrónico (o inicio rápido con Google), sin ningún dato de pago.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                ¿Qué tipo de cursos puedo encontrar en el buscador?
                            </button>
                        </h3>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Encontrarás acciones formativas vinculadas a las distintas Familias Profesionales (Administración y Gestión, Informática y Comunicaciones, Servicios Socioculturales, Comercio y Marketing, Sanidad, entre otras) publicadas directamente por los centros.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rf-cta-band">
                    <div>
                        <h2>Encuentra tu próximo curso oficial</h2>
                        <p>Accede gratis al buscador y consulta las convocatorias disponibles en tu provincia.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @guest
                            <a href="{{ route('register') }}" class="btn rf-btn-light btn-lg">Regístrate gratis</a>
                            <a href="{{ route('login') }}" class="btn rf-btn-outline-light btn-lg">Iniciar sesión</a>
                        @else
                            @if(Auth::user()->rol === 'alumno')
                                <a href="{{ route('alumno.index') }}" class="btn rf-btn-light btn-lg">Ir a mi buscador de cursos</a>
                            @else
                                <a href="{{ url('/') }}" class="btn rf-btn-light btn-lg">Explorar plataforma</a>
                            @endif
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
