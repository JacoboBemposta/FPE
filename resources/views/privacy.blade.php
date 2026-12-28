@extends('layouts.app')

@section('title', 'Política de Privacidad — RedFPE')

@section('content')

<section class="rf-subhero">
    <div class="container">
        <div class="rf-doc-wrap">
            <span class="rf-eyebrow">
                <span class="rf-eyebrow-dot" aria-hidden="true"></span>
                Marco Legal y Protección de Datos (RGPD)
            </span>
            <h1 class="rf-subhero-title">Política de Privacidad</h1>
            <p class="rf-subhero-lead mb-3">
                Transparencia íntegra y minimización en el tratamiento de datos personales. Sin cookies publicitarias ni cesiones comerciales a terceros.
            </p>
            <div class="small text-muted">
                <strong>Última actualización:</strong> {{ date('d/m/Y') }} · Aplicable a todos los perfiles registrados en RedFPE.
            </div>
        </div>
    </div>
</section>

<section class="rf-workspace">
    <div class="container">
        <div class="rf-doc-wrap">

            <!-- 1. Introducción -->
            <div class="rf-doc-section">
                <h2>1. Compromiso de privacidad</h2>
                <p class="mb-0">
                    En <strong>RedFPE</strong> protegemos la confidencialidad e integridad de tus datos personales en estricto cumplimiento del Reglamento General de Protección de Datos (RGPD - UE 2016/679) y de la Ley Orgánica 3/2018 de Protección de Datos Personales y garantía de los derechos digitales (LOPDGDD). Aplicamos de forma rigurosa el principio de <strong>minimización de datos</strong>, recabando únicamente la información indispensable para la operativa académica.
                </p>
            </div>

            <!-- 2. Datos recopilados -->
            <div class="rf-doc-section">
                <h2>2. ¿Qué datos recopilamos y con qué finalidad?</h2>
                <p class="mb-3">
                    La información tratada varía según el rol con el que operes dentro de la plataforma:
                </p>

                <div class="rf-table-card mb-3">
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Perfil de usuario</th>
                                    <th>Datos tratados</th>
                                    <th>Finalidad legítima</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-semibold">Todos los usuarios</td>
                                    <td>Nombre o denominación, correo electrónico y contraseña cifrada.</td>
                                    <td>Autenticación segura, gestión de sesión y comunicaciones esenciales del servicio. También el envío ocasional de novedades de RedFPE por correo, de las que puedes darte de baja en cualquier momento desde el enlace incluido en cada mensaje.</td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Academias</td>
                                    <td>Datos de contacto institucional, cursos programados y ubicación (municipio/provincia).</td>
                                    <td>Publicación de oferta formativa, coordinación académica y contacto con docentes y alumnado.</td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Docentes</td>
                                    <td>Certificados de profesionalidad asignados, provincia y datos de contacto profesional.</td>
                                    <td>Visibilidad ante centros formativos y envío voluntario de candidaturas docentes.</td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Alumnos en cursos académicos</td>
                                    <td>Nombre completo, DNI/NIE, correo y teléfono (almacenados con protección cifrada).</td>
                                    <td>Gestión administrativa de participantes y actas de calificación por parte de la academia responsable.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="alert alert-info mb-0">
                    <div class="small">
                        <strong>Nota específica sobre participantes matriculados por academias:</strong> Los datos identificativos (DNI/NIE y teléfono) de participantes incorporados a un curso académico son recabados por el centro formativo correspondiente. RedFPE actúa como encargado técnico del tratamiento bajo medidas de cifrado, declarando las academias disponer de la base jurídica y consentimiento requeridos.
                    </div>
                </div>
            </div>

            <!-- 3. Política de Cookies -->
            <div class="rf-doc-section">
                <h2>3. Política de Cookies: cero seguimiento</h2>
                <p>
                    En RedFPE <strong>no empleamos cookies de seguimiento, píxeles publicitarios ni herramientas que te identifiquen o te sigan por otras webs</strong>. Únicamente utilizamos dos cookies técnicas estrictamente necesarias para el funcionamiento seguro del protocolo web:
                </p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded border" style="background-color: var(--rf-bg-canvas);">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <code class="rf-code">{{ config('session.cookie') }}</code>
                                <span class="rf-status-badge rf-status-neutral">Sesión</span>
                            </div>
                            <p class="small text-muted mb-0 mt-2">
                                Mantiene autenticada tu sesión de forma segura mientras navegas entre paneles.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded border" style="background-color: var(--rf-bg-canvas);">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <code class="rf-code">XSRF-TOKEN</code>
                                <span class="rf-status-badge rf-status-neutral">Sesión</span>
                            </div>
                            <p class="small text-muted mb-0 mt-2">
                                Protege todos los formularios y peticiones frente a ataques de falsificación CSRF.
                            </p>
                        </div>
                    </div>
                </div>

                <h3 class="h6 fw-bold border-0 pb-0 mt-4 mb-2">Estadísticas de visitas sin cookies</h3>
                <p class="mb-0">
                    Para saber cuántas visitas recibe la web y qué páginas interesan más, usamos <strong>Cloudflare Web Analytics</strong> en las páginas públicas. No instala cookies ni guarda nada en tu dispositivo. Al cargar la página, Cloudflare, Inc. recibe tu dirección IP y datos técnicos como la página visitada, la web de procedencia, el país, el navegador, el tipo de dispositivo y los tiempos de carga, y nosotros solo vemos resultados agregados. No se utiliza en los paneles privados.
                </p>
            </div>

            <!-- 4. Uso de la información -->
            <div class="rf-doc-section">
                <h2>4. Utilización de la información</h2>
                <div class="row g-4">
                    <div class="col-md-6">
                        <h3 class="h6 fw-bold border-0 pb-0 mb-2">Operativa técnica</h3>
                        <ul class="rf-check-list">
                            <li><i class="fas fa-check"></i><span>Proporcionar acceso autenticado a tu espacio de trabajo</span></li>
                            <li><i class="fas fa-check"></i><span>Facilitar las comunicaciones directas que tú inicies</span></li>
                            <li><i class="fas fa-check"></i><span>Preservar la seguridad e integridad del servicio</span></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h3 class="h6 fw-bold border-0 pb-0 mb-2">Gestión formativa</h3>
                        <ul class="rf-check-list">
                            <li><i class="fas fa-check"></i><span>Conectar oferta y demanda docente por especialidad</span></li>
                            <li><i class="fas fa-check"></i><span>Organizar módulos, fechas de examen y calificaciones</span></li>
                            <li><i class="fas fa-check"></i><span>Atender consultas de soporte solicitadas por el usuario</span></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 5. Derechos RGPD -->
            <div class="rf-doc-section">
                <h2>5. Tus derechos de protección de datos</h2>
                <p>
                    Puedes ejercer en cualquier momento tus derechos reconocidos por el RGPD de forma gratuita:
                </p>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <div class="p-3 rounded border h-100">
                            <div class="fw-semibold text-dark small mb-1">Acceso y Portabilidad</div>
                            <div class="small text-muted">Solicitar confirmación y copia estructurada de los datos personales asociados a tu cuenta.</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded border h-100">
                            <div class="fw-semibold text-dark small mb-1">Rectificación</div>
                            <div class="small text-muted">Actualizar o corregir datos inexactos directamente desde «Editar perfil» o mediante solicitud.</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded border h-100">
                            <div class="fw-semibold text-dark small mb-1">Supresión inmediata</div>
                            <div class="small text-muted">Eliminar permanentemente tu cuenta y registros desde la opción «Eliminar cuenta» de tu perfil.</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded border h-100">
                            <div class="fw-semibold text-dark small mb-1">Limitación y Oposición</div>
                            <div class="small text-muted">Solicitar la limitación u oposición al tratamiento en los supuestos legalmente previstos.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. Contacto DPO -->
            <div class="rf-doc-section mb-0">
                <h2>6. Contacto de Protección de Datos</h2>
                <p class="mb-3">
                    Para cualquier consulta relativa a privacidad o ejercicio de derechos, puedes dirigirte directamente a nuestro equipo responsable:
                </p>
                <div class="d-flex flex-wrap gap-4 small">
                    <div>
                        <span class="text-muted d-block">Correo de privacidad y soporte</span>
                        <a href="mailto:info@redfpe.es" class="fw-semibold">info@redfpe.es</a>
                    </div>
                    <div>
                        <span class="text-muted d-block">Teléfono de atención</span>
                        <a href="tel:+34635156263" class="fw-semibold">+34 635 15 62 63</a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

@endsection
