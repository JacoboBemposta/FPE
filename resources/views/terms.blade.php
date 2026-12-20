@extends('layouts.app')

@section('title', 'Términos y Condiciones de Uso — RedFPE')

@section('content')

<section class="rf-subhero">
    <div class="container">
        <div class="rf-doc-wrap">
            <span class="rf-eyebrow">
                <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                Condiciones Generales del Servicio
            </span>
            <h1 class="rf-subhero-title">Términos y Condiciones de Uso</h1>
            <p class="rf-subhero-lead mb-3">
                Marco regulador del acceso y utilización de la plataforma RedFPE por parte de centros de formación, profesionales docentes y alumnado.
            </p>
            <div class="small text-muted">
                <strong>Última actualización:</strong> {{ date('d/m/Y') }} · El registro y uso de RedFPE implica la aceptación íntegra de estas condiciones.
            </div>
        </div>
    </div>
</section>

<section class="rf-workspace">
    <div class="container">
        <div class="rf-doc-wrap">

            <!-- 1. Aceptación -->
            <div class="rf-doc-section">
                <h2>1. Aceptación de las condiciones</h2>
                <p>
                    Al registrarte, acceder o utilizar <strong>RedFPE</strong>, aceptas quedar vinculado jurídicamente por los presentes Términos y Condiciones, por nuestra <a href="{{ route('privacy') }}">Política de Privacidad</a> y por la normativa española y europea aplicable. Si no estás conforme con alguno de sus apartados, debes abstenerte de utilizar el servicio.
                </p>
                <div class="alert alert-info mb-0">
                    <div class="small">
                        <strong>Particularidades por perfil:</strong> Determinadas funcionalidades y responsabilidades operativas se aplican de forma específica según actúes como <strong>Academia</strong>, <strong>Docente</strong> o <strong>Alumno</strong>.
                    </div>
                </div>
            </div>

            <!-- 2. Objeto y naturaleza del servicio -->
            <div class="rf-doc-section">
                <h2>2. Descripción y naturaleza del servicio</h2>
                <p>
                    RedFPE es una plataforma tecnológica orientada a la Formación Profesional para el Empleo que facilita la gestión académica y la puesta en contacto entre:
                </p>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="p-3 rounded border h-100" style="background-color: var(--rf-bg-canvas);">
                            <div class="fw-semibold text-dark small mb-1">Academias</div>
                            <div class="small text-muted">Programan cursos del catálogo oficial, gestionan módulos/calificaciones y buscan docentes.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded border h-100" style="background-color: var(--rf-bg-canvas);">
                            <div class="fw-semibold text-dark small mb-1">Docentes</div>
                            <div class="small text-muted">Configuran su cartera de certificados habilitados y presentan candidaturas a centros.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded border h-100" style="background-color: var(--rf-bg-canvas);">
                            <div class="fw-semibold text-dark small mb-1">Alumnado</div>
                            <div class="small text-muted">Consulta convocatorias formativas por localidad y solicita información sin coste.</div>
                        </div>
                    </div>
                </div>
                <p class="mb-0">
                    RedFPE actúa exclusivamente como <strong>intermediario tecnológico</strong>, sin ser parte contractual en las relaciones laborales, mercantiles o académicas que puedan formalizarse entre los usuarios.
                </p>
            </div>

            <!-- 3. Registro y custodia de cuenta -->
            <div class="rf-doc-section">
                <h2>3. Registro y seguridad de la cuenta</h2>
                <div class="rf-table-card mb-3">
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Tipo de cuenta</th>
                                    <th>Información requerida</th>
                                    <th>Validación</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-semibold">Cuenta general</td>
                                    <td>Nombre o denominación real, correo válido y contraseña segura.</td>
                                    <td>Verificación por correo electrónico o proveedor OAuth.</td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Academias y Docentes</td>
                                    <td>Datos identificativos profesionales y especialidades formativas.</td>
                                    <td>Comprobación documental directa entre las partes contratantes.</td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Participantes matriculados</td>
                                    <td>DNI/NIE, nombre y contacto académico gestionado por el centro.</td>
                                    <td>Verificación directa por la academia responsable del curso.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="alert alert-warning mb-0">
                    <div class="small">
                        <strong>Custodia de credenciales:</strong> Cada usuario es responsable de preservar la confidencialidad de su contraseña y de notificar de inmediato cualquier acceso no autorizado a su cuenta.
                    </div>
                </div>
            </div>

            <!-- 4. Reglas de conducta -->
            <div class="rf-doc-section">
                <h2>4. Uso adecuado y prohibiciones</h2>
                <div class="row g-4">
                    <div class="col-md-6">
                        <h3 class="h6 fw-bold border-0 pb-0 mb-2">Compromisos del usuario</h3>
                        <ul class="rf-check-list">
                            <li><i class="fas fa-check"></i><span>Facilitar datos veraces, exactos y actualizados</span></li>
                            <li><i class="fas fa-check"></i><span>Mantener una comunicación profesional y respetuosa</span></li>
                            <li><i class="fas fa-check"></i><span>Emplear la plataforma exclusivamente con fines formativos</span></li>
                            <li><i class="fas fa-check"></i><span>Cumplir la normativa vigente en protección de datos</span></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h3 class="h6 fw-bold border-0 pb-0 mb-2">Conductas no permitidas</h3>
                        <ul class="rf-check-list">
                            <li><i class="fas fa-ban text-danger"></i><span>Suplantar la identidad de personas, docentes o centros</span></li>
                            <li><i class="fas fa-ban text-danger"></i><span>Remitir comunicaciones comerciales no solicitadas (spam)</span></li>
                            <li><i class="fas fa-ban text-danger"></i><span>Publicar información falsa o ajena al ámbito educativo</span></li>
                            <li><i class="fas fa-ban text-danger"></i><span>Intentar vulnerar controles de acceso o seguridad técnica</span></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 5. Propiedad intelectual -->
            <div class="rf-doc-section">
                <h2>5. Propiedad intelectual</h2>
                <p>
                    El código, diseño visual, estructura, marca y contenidos propios de <strong>RedFPE</strong> están protegidos por la legislación vigente sobre propiedad intelectual e industrial. El usuario conserva íntegramente los derechos sobre la información y documentación que aporte, concediendo únicamente la autorización técnica imprescindible para su visualización dentro del funcionamiento normal de la plataforma.
                </p>
            </div>

            <!-- 6. Limitación de responsabilidad -->
            <div class="rf-doc-section">
                <h2>6. Régimen de responsabilidad</h2>
                <p>
                    Los acuerdos laborales, contrataciones docentes o matrículas formalizadas tras un contacto iniciado en RedFPE son responsabilidad exclusiva de las partes intervinientes. Corresponde a cada academia verificar las titulaciones, acreditaciones docentes y requisitos legales exigidos por la administración competente antes de formalizar cualquier contratación o inscripción.
                </p>
            </div>

            <!-- 7. Modificaciones y jurisdicción -->
            <div class="rf-doc-section mb-0">
                <h2>7. Modificaciones, legislación aplicable y contacto</h2>
                <p>
                    RedFPE podrá actualizar estas condiciones para adaptarlas a mejoras funcionales o cambios normativos, reflejando siempre la fecha de revisión vigente. Los presentes términos se rigen por la <strong>legislación española</strong>, sometiéndose cualquier controversia no resuelta amistosamente a los juzgados y tribunales competentes conforme a derecho (jurisdicción de Madrid, salvo fuero imperativo aplicable).
                </p>
                <div class="pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="small text-muted">
                        Consultas legales o contractuales: <a href="mailto:contacto@redfpe.com" class="fw-semibold">contacto@redfpe.com</a>
                    </div>
                    <a href="mailto:contacto@redfpe.com" class="btn btn-secondary btn-sm">
                        <i class="fas fa-envelope"></i>Contactar con soporte legal
                    </a>
                </div>
            </div>

        </div>
    </div>
</section>

@endsection
