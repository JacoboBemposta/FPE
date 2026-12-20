@extends('layouts.app')

@section('title', 'Centro de Ayuda y Soporte — RedFPE')

@section('content')

<!-- Cabecera Centro de Ayuda -->
<section class="rf-subhero">
    <div class="container">
        <div class="row align-items-center justify-content-between g-4">
            <div class="col-lg-7">
                <span class="rf-eyebrow">
                    <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                    Asistencia y Documentación
                </span>
                <h1 class="rf-subhero-title">Centro de Ayuda de RedFPE</h1>
                <p class="rf-subhero-lead">
                    Guías rápidas de uso, vídeo tutoriales y respuestas a las consultas más habituales para academias, docentes y alumnado.
                </p>
            </div>
            <div class="col-lg-5">
                <div class="rf-panel">
                    <label for="helpSearch" class="form-label">Filtrar preguntas frecuentes</label>
                    <div class="rf-input-group">
                        <i class="fas fa-search rf-input-icon" aria-hidden="true"></i>
                        <input type="text"
                               id="helpSearch"
                               class="form-control"
                               placeholder="Ej.: contraseña, pagos, certificados, privacidad...">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Áreas de Ayuda por Perfil -->
<section class="rf-section-white">
    <div class="container">
        <h2 class="visually-hidden">Áreas de ayuda por perfil</h2>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="rf-panel d-flex flex-column">
                    <div class="rf-panel-head-center">
                        <h3>Cuenta y Acceso</h3>
                    </div>
                    <p class="text-muted small flex-grow-1">
                        Registro, verificación de correo electrónico, elección de rol, edición de perfil y recuperación de contraseña.
                    </p>
                    <div class="pt-2 border-top text-center">
                        <a href="#faqAccordion" class="rf-link-subtle">
                            Consultar respuestas <i class="fas fa-arrow-down" style="font-size: 0.72rem;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="rf-panel d-flex flex-column">
                    <div class="rf-panel-head-center">
                        <h3>Para Academias</h3>
                    </div>
                    <p class="text-muted small flex-grow-1">
                        Asignación de cursos, cronograma de unidades formativas, gestión de alumnado, actas y contacto con docentes.
                    </p>
                    <div class="pt-2 border-top text-center">
                        <button type="button"
                                class="btn btn-outline-primary btn-sm w-100"
                                data-bs-toggle="modal"
                                data-bs-target="#videoTutorialModal">
                            <i class="fas fa-play me-1" style="font-size: 0.72rem;"></i>Ver vídeo tutorial
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="rf-panel d-flex flex-column">
                    <div class="rf-panel-head-center">
                        <h3>Para Docentes</h3>
                    </div>
                    <p class="text-muted small flex-grow-1">
                        Configuración de certificados habilitados, búsqueda de convocatorias próximas y envío de candidatura con CV.
                    </p>
                    <div class="pt-2 border-top text-center">
                        <a href="{{ route('docentes') }}" class="rf-link-subtle">
                            Guía para docentes <i class="fas fa-arrow-right" style="font-size: 0.72rem;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="rf-panel d-flex flex-column">
                    <div class="rf-panel-head-center">
                        <h3>Para Alumnos</h3>
                    </div>
                    <p class="text-muted small flex-grow-1">
                        Uso gratuito del buscador local de cursos, consulta del repertorio oficial y solicitud de información al centro.
                    </p>
                    <div class="pt-2 border-top text-center">
                        <a href="{{ route('alumnos') }}" class="rf-link-subtle">
                            Guía para alumnado <i class="fas fa-arrow-right" style="font-size: 0.72rem;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal Vídeo Tutorial para Academias -->
<div class="modal fade" id="videoTutorialModal" tabindex="-1" aria-labelledby="videoTutorialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="videoTutorialModalLabel">Tutorial operativo para Academias</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-0">
                <div class="ratio ratio-16x9">
                    <iframe src="https://www.youtube.com/embed/34tXk7AQLCQ"
                            title="Vídeo tutorial para academias — RedFPE"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen>
                    </iframe>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="small text-muted">Recorrido paso a paso por el panel de Academia</span>
                <a href="https://www.youtube.com/watch?v=34tXk7AQLCQ"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-secondary btn-sm">
                    <i class="fab fa-youtube text-danger"></i>Abrir en YouTube ↗
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Preguntas Frecuentes y Canales de Soporte -->
<section class="rf-section-canvas" style="border-bottom: none;">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Preguntas frecuentes</span>
                <h2 class="rf-section-title mb-4">Respuestas rápidas</h2>

                <div class="accordion rf-accordion" id="faqAccordion">
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                ¿Cómo recupero o cambio mi contraseña de acceso?
                            </button>
                        </h3>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                En la pantalla de <a href="{{ route('login') }}">inicio de sesión</a> selecciona la opción <strong>«¿Olvidaste tu contraseña?»</strong>. Te enviaremos un enlace seguro a tu correo electrónico para restablecerla de inmediato.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                ¿Cómo funciona el modelo de acceso y suscripciones?
                            </button>
                        </h3>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <ul class="mb-2 ps-3">
                                    <li><strong>Alumnado:</strong> acceso 100 % gratuito de forma permanente.</li>
                                    <li><strong>Academias y Docentes:</strong> acceso gratuito en la versión operativa actual; cuando el sistema de suscripción está activo, los pagos se procesan de forma cifrada mediante Stripe.</li>
                                </ul>
                                RedFPE nunca almacena datos de tarjetas bancarias en sus servidores.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                ¿Cómo puedo cambiar el rol o nombre de mi cuenta?
                            </button>
                        </h3>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Una vez iniciada la sesión, despliega tu menú de usuario en la esquina superior derecha y pulsa en <strong>«Editar perfil»</strong> para actualizar tu nombre o cambiar entre los perfiles de Academia, Docente o Alumno.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                ¿Cómo se protegen mis datos personales y cómo puedo darme de baja?
                            </button>
                        </h3>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Operamos bajo cumplimiento estricto del RGPD: comunicaciones cifradas TLS, ausencia total de cookies de seguimiento publicitario y opción directa de <strong>eliminación permanente de cuenta</strong> desde tu menú de perfil. Consulta todos los detalles en nuestra <a href="{{ route('privacy') }}">Política de Privacidad</a>.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Atención directa</span>
                <h2 class="rf-section-title mb-4">Canales de soporte</h2>

                <div class="d-flex flex-column gap-3">
                    <div class="rf-panel">
                        <div class="d-flex align-items-start gap-3">
                            <span class="rf-panel-icon"><i class="fas fa-envelope"></i></span>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Correo electrónico</h3>
                                <p class="text-muted small mb-2">Atención personalizada con respuesta habitual en menos de 24 horas laborables.</p>
                                <a href="mailto:contacto@redfpe.com" class="fw-semibold small">contacto@redfpe.com</a>
                            </div>
                        </div>
                    </div>

                    <div class="rf-panel">
                        <div class="d-flex align-items-start gap-3">
                            <span class="rf-panel-icon"><i class="fas fa-phone"></i></span>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Asistencia telefónica</h3>
                                <p class="text-muted small mb-2">Soporte directo en horario peninsular español (UTC+1).</p>
                                <a href="tel:+34635156263" class="fw-semibold small">+34 635 15 62 63</a>
                            </div>
                        </div>
                    </div>

                    <div class="rf-panel">
                        <div class="d-flex align-items-start gap-3">
                            <span class="rf-panel-icon"><i class="fas fa-comments"></i></span>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Comunidad y mensajería</h3>
                                <p class="text-muted small mb-0">
                                    También puedes seguir las novedades y comunicarte a través de nuestros canales oficiales de LinkedIn y Telegram enlazados en el pie de página.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var helpSearch = document.getElementById('helpSearch');
    var faqItems = document.querySelectorAll('#faqAccordion .accordion-item');

    if (helpSearch) {
        helpSearch.addEventListener('input', function(e) {
            var term = e.target.value.toLowerCase().trim();
            faqItems.forEach(function(item) {
                var text = item.textContent.toLowerCase();
                item.style.display = (term === '' || text.indexOf(term) !== -1) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush

@endsection
