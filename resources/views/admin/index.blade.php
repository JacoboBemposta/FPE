@extends('layouts.app')

@section('title', 'Panel de Administración — RedFPE')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Administración General</span>
            <h1 class="rf-page-title">Catálogo y Configuración del Sistema</h1>
            <p class="rf-page-subtitle">Gestiona Familias Profesionales, Certificados, Módulos, Unidades Formativas y el estado de suscripciones.</p>
        </div>

        <div class="rf-toolbar-actions">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#fallosModal">
                <i class="fas fa-screwdriver-wrench"></i>Solucionar fallos
                @if($fallos->count())<span class="badge bg-danger ms-1">{{ $fallos->count() }}</span>@endif
            </button>
            <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#comunicadoModal">
                <i class="fas fa-envelope"></i>Escribir a los usuarios
            </button>
            <a href="{{ route('admin.stats') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-chart-line"></i>Estadísticas
            </a>
            <a href="{{ route('admin.stripe.sync') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-rotate"></i>Stripe Sync
            </a>
            <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#crearFamiliaModal">
                <i class="fas fa-plus"></i>Nueva Familia
            </button>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#crearCursoModal">
                <i class="fas fa-plus"></i>Nuevo Curso
            </button>
        </div>
    </div>

    <!-- Barra de Control Rápido (Suscripciones + Métricas) -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="rf-panel d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="fw-semibold text-dark">Sistema de suscripciones</span>
                        <span id="estadoActual" class="rf-status-badge {{ $sistema_suscripciones_activo ? 'rf-status-success' : 'rf-status-neutral' }}">
                            {{ $sistema_suscripciones_activo ? 'ACTIVO' : 'INACTIVO' }}
                        </span>
                    </div>
                    <div class="small text-muted">
                        Cuando está activo, academias y docentes requieren suscripción vigente para iniciar contactos.
                    </div>
                </div>

                <div class="form-check form-switch m-0">
                    <input class="form-check-input"
                           type="checkbox"
                           role="switch"
                           id="sistemaSuscripciones"
                           style="width: 2.6em; height: 1.35em; cursor: pointer;"
                           {{ $sistema_suscripciones_activo ? 'checked' : '' }}>
                    <label class="form-check-label visually-hidden" for="sistemaSuscripciones">
                        Activar sistema de suscripciones
                    </label>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="rf-panel d-flex align-items-center justify-content-between gap-3 py-3">
                <div>
                    <div class="fw-semibold text-dark mb-1">Monitorización y correos</div>
                    <div class="small text-muted">Consulta métricas de usuarios, ingresos y trazabilidad de emails.</div>
                </div>
                <a href="{{ route('admin.stats') }}" class="btn btn-secondary btn-sm flex-shrink-0">
                    Abrir panel <i class="fas fa-arrow-right ms-1" style="font-size: 0.72rem;"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Acordeón de Familias Profesionales -->
    <div class="accordion rf-accordion d-flex flex-column gap-2" id="familiasAccordion">
        @foreach($familiasProfesionales as $familia)
            <div class="accordion-item mb-0">
                <h2 class="accordion-header" id="familiaHeading{{ $familia->id }}">
                    <button class="accordion-button collapsed"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#familiaCollapse{{ $familia->id }}"
                            aria-expanded="false"
                            aria-controls="familiaCollapse{{ $familia->id }}">
                        <span class="d-flex justify-content-between align-items-center w-100 pe-3">
                            <span class="d-flex align-items-center gap-2">
                                <span class="rf-code">{{ $familia->codigo }}</span>
                                <span>{{ $familia->nombre }}</span>
                            </span>
                            <span class="rf-status-badge rf-status-neutral">{{ $familia->cursos_count ?? 0 }} cursos</span>
                        </span>
                    </button>
                </h2>

                <div id="familiaCollapse{{ $familia->id }}"
                     class="accordion-collapse collapse"
                     aria-labelledby="familiaHeading{{ $familia->id }}"
                     data-bs-parent="#familiasAccordion">
                    <div class="accordion-body" style="background-color: var(--rf-bg-canvas);">
                        <div id="cursos-container-{{ $familia->id }}"
                             class="cursos-container"
                             data-url="{{ url('/admin/familias/'.$familia->id.'/cursos') }}">
                            <div class="d-flex justify-content-center py-4">
                                <div class="spinner-border spinner-border-sm text-secondary" role="status">
                                    <span class="visually-hidden">Cargando cursos...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@include('admin.partials.fallos-y-comunicado')

<!-- Modal Crear Familia -->
<div class="modal fade" id="crearFamiliaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('admin.familias-profesionales.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Familia Profesional</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Código</label>
                        <input type="text" name="codigo" class="form-control" placeholder="Ej.: ADG" required>
                    </div>
                    <div>
                        <label class="form-label">Denominación</label>
                        <input type="text" name="nombre" class="form-control" placeholder="Ej.: Administración y Gestión" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar familia</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Crear Curso -->
<div class="modal fade" id="crearCursoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('admin.cursos.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Certificado / Curso</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Familia Profesional</label>
                        <select name="familia_profesional_id" class="form-select" required>
                            @foreach($familiasProfesionales as $familia)
                                <option value="{{ $familia->id }}">{{ $familia->codigo }} — {{ $familia->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Código</label>
                            <input type="text" name="codigo" class="form-control" placeholder="Ej.: ADGD0108" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Horas totales</label>
                            <input type="number" name="horas" class="form-control" placeholder="Ej.: 630">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Denominación</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">Cualificación de referencia</label>
                        <input type="text" name="cualificacion" class="form-control" placeholder="Ej.: ADG308_3">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar curso</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Curso -->
<div class="modal fade" id="editarCursoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="editarCursoForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Editar Certificado / Curso</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="curso_id" id="editCursoId">
                    <div class="mb-3">
                        <label class="form-label">Familia Profesional</label>
                        <select name="familia_profesional_id" id="editCursoFamilia" class="form-select" required>
                            @foreach($familiasProfesionales as $familia)
                                <option value="{{ $familia->id }}">{{ $familia->codigo }} — {{ $familia->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Código</label>
                            <input type="text" name="codigo" id="editCursoCodigo" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Horas totales</label>
                            <input type="number" name="horas" id="editCursoHoras" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Denominación</label>
                        <input type="text" name="nombre" id="editCursoNombre" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">Cualificación</label>
                        <input type="text" name="cualificacion" id="editCursoCualificacion" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Actualizar curso</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Agregar Módulo -->
<div class="modal fade" id="agregarModuloModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="agregarModuloForm" method="POST" action="">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Añadir Módulo Formativo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="curso_id" id="addModuloCursoId">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Código del módulo</label>
                            <input type="text" name="codigo" id="addModuloCodigo" class="form-control" placeholder="Ej.: MF0231_3" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Horas</label>
                            <input type="number" name="horas" id="addModuloHoras" class="form-control" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Denominación del módulo</label>
                        <input type="text" name="nombre" id="addModuloNombre" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar módulo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Agregar Unidad Formativa -->
<div class="modal fade" id="agregarUnidadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="agregarUnidadForm" method="POST" action="{{ route('admin.unidades.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Añadir Unidad Formativa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="modulo_id" id="addUnidadModuloId">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Código</label>
                            <input type="text" name="codigo" id="addUnidadCodigo" class="form-control" placeholder="Ej.: UF0314" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Horas</label>
                            <input type="number" name="horas" id="addUnidadHoras" class="form-control">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Denominación</label>
                        <input type="text" name="nombre" id="addUnidadNombre" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar unidad</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('public/js/admin.js?v=2') }}"></script>
@endsection
