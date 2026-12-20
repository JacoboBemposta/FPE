@extends('layouts.app')

@section('title', 'Sobre RedFPE — Formación Profesional para el Empleo')

@section('content')

<!-- Cabecera Editorial -->
<section class="rf-subhero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="rf-eyebrow">
                    <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                    Identidad e Historia
                </span>
                <h1 class="rf-subhero-title">Creada por docentes para conectar de forma directa a todo el sector FPE</h1>
                <p class="rf-subhero-lead">
                    RedFPE nace desde la experiencia real en el aula para eliminar la fragmentación entre centros de formación acreditados, profesionales de la enseñanza y alumnado en España.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Nuestra Historia -->
<section class="rf-section-white">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-5">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Origen del proyecto</span>
                <h2 class="rf-section-title">De una necesidad real en el sector docente a una red abierta</h2>
                <p class="text-muted mb-0">
                    Una iniciativa impulsada con criterio pedagógico, rigor técnico y vocación de servicio público.
                </p>
            </div>
            <div class="col-lg-7">
                <div class="rf-panel">
                    <p class="mb-3">
                        RedFPE surgió de la experiencia compartida por un grupo de <strong>docentes recién incorporados</strong> al ámbito de la Formación Profesional para el Empleo. Al buscar oportunidades estables e intentar colaborar con centros formativos, comprobamos una brecha evidente en el sector.
                    </p>
                    <p class="mb-3">
                        El proceso habitual de búsqueda y selección docente estaba disperso en múltiples canales generalistas, lentos y poco adaptados a la estructura de los <strong>Certificados de Profesionalidad</strong>: las academias tenían dificultades para localizar formadores habilitados por código y provincia, mientras que los nuevos docentes carecían de un escaparate especializado donde mostrar su cualificación.
                    </p>
                    <p class="mb-0">
                        Esa doble necesidad nos llevó a construir una plataforma específica, sobria y accesible que conecta directamente a <strong>academias, docentes y alumnado</strong> sin intermediarios.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Misión y Visión -->
<section class="rf-section-canvas">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="rf-panel-brand">
                    <span class="rf-eyebrow text-white-50 mb-2">Propósito</span>
                    <h2 class="h4 fw-bold mb-3">Nuestra Misión</h2>
                    <p class="small mb-4" style="color: #CBD5E1; line-height: 1.65;">
                        Democratizar el acceso a oportunidades formativas y laborales mediante una infraestructura digital que elimine las barreras entre centros educativos, profesionales de la enseñanza y ciudadanía.
                    </p>
                    <ul class="rf-check-list">
                        <li><i class="fas fa-check"></i><span>Facilitar el contacto directo entre academias y formadores</span></li>
                        <li><i class="fas fa-check"></i><span>Simplificar la programación curricular y gestión académica</span></li>
                        <li><i class="fas fa-check"></i><span>Visibilizar el talento docente desde el primer día</span></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="rf-panel">
                    <span class="rf-eyebrow mb-2"><span class="rf-eyebrow-dot"></span>Horizonte</span>
                    <h2 class="h4 fw-bold mb-3">Nuestra Visión</h2>
                    <p class="text-muted mb-4" style="font-size: 0.94rem; line-height: 1.65;">
                        Consolidarnos como la red de referencia en España para la Formación Profesional para el Empleo, donde cada academia localice al docente idóneo, cada formador desarrolle su carrera con estabilidad y cada alumno encuentre formación oficial accesible en su municipio.
                    </p>
                    <div class="row g-3 pt-2 border-top">
                        <div class="col-sm-6">
                            <div class="fw-semibold small text-dark mb-1">Transparencia total</div>
                            <div class="text-muted" style="font-size: 0.82rem;">Comunicación sin comisiones ni capas opacas entre las partes.</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="fw-semibold small text-dark mb-1">Tecnología accesible</div>
                            <div class="text-muted" style="font-size: 0.82rem;">Interfaz clara pensada para cualquier usuario sin curva de aprendizaje.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Valores y Actores -->
<section class="rf-section-white" style="border-bottom: none;">
    <div class="container">
        <div class="rf-section-header">
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Principios rectores</span>
            <h2 class="rf-section-title">Valores que guían cada decisión en RedFPE</h2>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Compromiso Docente</h3>
                    </div>
                    <p class="text-muted small mb-0">
                        Diseñada desde dentro del sector educativo, respondiendo a las necesidades reales de aulas y centros.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Trato Directo</h3>
                    </div>
                    <p class="text-muted small mb-0">
                        Procesos claros, sin intermediación comercial, favoreciendo acuerdos ágiles entre instituciones y profesionales.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Sencillez Operativa</h3>
                    </div>
                    <p class="text-muted small mb-0">
                        Herramientas precisas que resuelven la programación modular y las calificaciones sin complejidad innecesaria.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="rf-panel">
                    <div class="rf-panel-head-center">
                        <h3>Comunidad Abierta</h3>
                    </div>
                    <p class="text-muted small mb-0">
                        Crecimiento colaborativo donde centros, docentes y alumnado obtienen valor real y respetuoso con su privacidad.
                    </p>
                </div>
            </div>
        </div>

        <div class="rf-cta-band">
            <div>
                <h2>Forma parte de la red educativa RedFPE</h2>
                <p>Tanto si diriges una academia como si impartes formación o buscas cursos oficiales en tu provincia.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @auth
                    <a href="{{ Auth::user()->rol === 'academia' ? route('academia.miscursos') : (Auth::user()->rol === 'profesor' ? route('profesor.miscursos') : (Auth::user()->rol === 'admin' ? route('admin.panel') : route('alumno.index'))) }}"
                       class="btn rf-btn-light btn-lg">
                        Ir a mi Panel
                    </a>
                @else
                    <a href="{{ route('register') }}" class="btn rf-btn-light btn-lg">Crear cuenta gratis</a>
                    <a href="{{ route('login') }}" class="btn rf-btn-outline-light btn-lg">Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </div>
</section>

@endsection
