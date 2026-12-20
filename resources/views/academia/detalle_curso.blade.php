@extends('layouts.app')

@section('title', ($cursoAcademico->curso->codigo ?? 'Detalle') . ' — Gestión de Curso')

@section('content')
<div class="container rf-workspace">

    @php
        $docente = $cursoAcademico->alumnos->where('es_profesor', 1)->first();
        $detalles = $cursoAcademico->detallesCurso ?? collect();
        $modulos = $cursoAcademico->curso->modulos ?? collect();
    @endphp

    <!-- Cabecera del Curso -->
    <div class="rf-page-header">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <span class="rf-code">{{ $cursoAcademico->curso->codigo ?? 'N/A' }}</span>
                <span class="rf-status-badge rf-status-neutral">
                    {{ $cursoAcademico->curso->FamiliaProfesional->nombre ?? 'Familia no asignada' }}
                </span>
            </div>
            <h1 class="rf-page-title">{{ $cursoAcademico->curso->nombre ?? 'Curso Académico' }}</h1>
            <p class="rf-page-subtitle">
                {{ $cursoAcademico->curso->horas ?? '0' }} horas lectivas
                · {{ $cursoAcademico->alumnos->count() }}/25 participantes registrados
                @if($docente)
                    · Docente: <strong class="text-dark">{{ $docente->nombre }}</strong>
                @endif
            </p>
        </div>

        <div class="rf-toolbar-actions">
            <button type="button" class="btn btn-secondary btn-sm" id="btnDetallesCurso">
                <i class="fas fa-chevron-down me-2"></i>Detalles del Curso
            </button>

            <a href="{{ route('academia.calificaciones', ['cursoAcademicoId' => $cursoAcademico->id]) }}"
               class="btn btn-outline-primary btn-sm">
                <i class="fas fa-clipboard-check"></i>Calificaciones
            </a>

            @if($cursoAcademico->alumnos->count() < 25)
                <a href="#addAlumnoModal" class="btn btn-primary btn-sm">
                    <i class="fas fa-user-plus"></i>Agregar Participante
                </a>
            @endif

            <a href="{{ route('academia.miscursos') }}" class="btn rf-btn-ghost btn-sm">
                <i class="fas fa-arrow-left"></i>Mis Cursos
            </a>
        </div>
    </div>

    @if($cursoAcademico->alumnos->count() >= 25)
        <div class="alert alert-warning mb-4">
            <i class="fas fa-circle-exclamation me-2"></i>Se ha alcanzado el cupo máximo de 25 participantes en este curso.
        </div>
    @endif

    <!-- Desglose de Módulos y Unidades Formativas (Cronograma) -->
    <div id="cursoDetalles" class="hidden mb-4">
        <div class="rf-panel">
            <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-0">Planificación de Módulos y Unidades Formativas</h2>
                    <span class="small text-muted">Las fechas modificadas se guardan automáticamente al cambiar de campo.</span>
                </div>
                <span class="rf-status-badge rf-status-neutral">{{ $modulos->count() }} módulos</span>
            </div>

            @if($modulos->count() > 0)
                <div class="d-flex flex-column gap-2">
                    @foreach($modulos as $modulo)
                        <div class="modulo-container border rounded overflow-hidden">
                            <div class="modulo-header d-flex justify-content-between align-items-center px-3 py-2" style="background-color: var(--rf-bg-subtle);">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="rf-code">{{ $modulo->codigo ?? 'N/A' }}</span>
                                    <span class="fw-medium small text-dark">{{ $modulo->nombre ?? 'Sin nombre' }}</span>
                                    <span class="rf-status-badge rf-status-neutral">
                                        {{ $modulo->unidades->count() ?? 0 }} unidades
                                    </span>
                                </div>
                                <button class="btn btn-secondary btn-sm py-1 px-2" type="button" aria-label="Mostrar u ocultar unidades del módulo">
                                    <i class="fas fa-chevron-down" style="font-size: 0.75rem;"></i>
                                </button>
                            </div>

                            <div id="modulo-{{ $modulo->id ?? 0 }}" class="modulo-content hidden p-3 bg-white border-top">
                                <div class="table-responsive">
                                    <table class="table rf-table">
                                        <thead>
                                            <tr>
                                                <th>Unidad / Módulo</th>
                                                <th>Inicio</th>
                                                <th>Fin</th>
                                                <th>Examen Inicial</th>
                                                <th>Examen Final</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if(isset($modulo->unidades) && $modulo->unidades->count() > 0)
                                                @foreach($modulo->unidades as $unidad)
                                                    @php
                                                        $detalle = $detalles->where('unidad_formativa_id', $unidad->id)->first();
                                                    @endphp
                                                    <tr>
                                                        <td>
                                                            <span class="rf-code mb-1">{{ $unidad->codigo ?? 'N/A' }}</span>
                                                            <div class="small fw-medium">{{ $unidad->nombre ?? 'Sin nombre' }}</div>
                                                        </td>
                                                        @foreach(['inicio','fin','Examen0','ExamenF'] as $campo)
                                                            @php
                                                                $fecha = optional($detalle)->{$campo}
                                                                    ? \Carbon\Carbon::parse($detalle->{$campo})->format('Y-m-d')
                                                                    : '';
                                                            @endphp
                                                            <td>
                                                                <input type="date"
                                                                       class="form-control form-control-sm fecha-cambio"
                                                                       data-unidad="{{ $unidad->id }}"
                                                                       data-campo="{{ $campo }}"
                                                                       data-detalle="{{ optional($detalle)->id ?? '' }}"
                                                                       value="{{ $fecha }}">
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            @else
                                                @php
                                                    $detalleModulo = $detalles->where('modulo_id', $modulo->id)->whereNull('unidad_formativa_id')->first();
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <span class="rf-code mb-1">{{ $modulo->codigo ?? 'N/A' }} · Módulo completo</span>
                                                        <div class="small fw-medium">{{ $modulo->nombre ?? 'Sin nombre' }}</div>
                                                    </td>
                                                    @foreach(['inicio','fin','Examen0','ExamenF'] as $campo)
                                                        @php
                                                            $fecha = optional($detalleModulo)->{$campo}
                                                                ? \Carbon\Carbon::parse($detalleModulo->{$campo})->format('Y-m-d')
                                                                : '';
                                                        @endphp
                                                        <td>
                                                            <input type="date"
                                                                   class="form-control form-control-sm fecha-cambio"
                                                                   data-modulo="{{ $modulo->id }}"
                                                                   data-campo="{{ $campo }}"
                                                                   data-detalle="{{ optional($detalleModulo)->id ?? '' }}"
                                                                   value="{{ $fecha }}">
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="alert alert-warning mb-0">
                    <i class="fas fa-triangle-exclamation me-2"></i>Este certificado no tiene módulos asignados todavía.
                </div>
            @endif
        </div>
    </div>

    <!-- Tabla de Participantes Inscritos -->
    <div class="rf-table-card">
        <div class="rf-table-meta">
            <span class="fw-semibold text-dark">Participantes inscritos (Alumnado y Docente)</span>
            <span>Total: <strong>{{ $cursoAcademico->alumnos->count() }}</strong></span>
        </div>

        <div class="table-responsive">
            <table class="table rf-table">
                <thead>
                    <tr>
                        <th>DNI / NIE</th>
                        <th>Nombre completo</th>
                        <th>Correo electrónico</th>
                        <th>Teléfono</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cursoAcademico->alumnos as $alumno)
                        <tr>
                            <td class="rf-mono small">{{ $alumno->dni ?: '—' }}</td>
                            <td class="fw-medium">
                                {{ $alumno->nombre }}
                                @if($alumno->es_profesor)
                                    <span class="rf-status-badge rf-status-success ms-2">Docente</span>
                                @endif
                            </td>
                            <td class="text-muted">{{ $alumno->email ?: '—' }}</td>
                            <td class="rf-mono small text-muted">{{ $alumno->telefono ?: '—' }}</td>
                            <td class="text-end">
                                <div class="rf-row-actions justify-content-end">
                                    <a href="#editAlumnoModal-{{ $alumno->id }}"
                                       class="btn rf-icon-btn"
                                       title="Editar participante">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form method="POST" action="{{ route('academia.eliminarAlumno', $alumno->id) }}" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn rf-icon-btn rf-icon-btn-danger btn-danger"
                                                title="Eliminar participante">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                No hay participantes inscritos todavía en este curso.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal :target aislado para Agregar Participante -->
<div id="addAlumnoModal" class="rf-target-modal" role="dialog" aria-labelledby="addAlumnoTitle">
    <div class="rf-target-modal-dialog">
        <div class="rf-target-modal-header">
            <h5 class="modal-title mb-0" id="addAlumnoTitle">Agregar participante (Alumno o Docente)</h5>
            <a href="#" class="rf-target-modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="rf-target-modal-body">
            <form method="POST" action="{{ route('academia.guardarAlumno') }}">
                @csrf
                <input type="hidden" name="curso_academico_id" value="{{ $cursoAcademico->id }}">

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label for="dni" class="form-label">DNI / NIE</label>
                        <input type="text" class="form-control" id="dni" name="dni" maxlength="15">
                    </div>
                    <div class="col-md-7">
                        <label for="nombre" class="form-label">Nombre completo</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required maxlength="255">
                    </div>
                    <div class="col-md-7">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                    <div class="col-md-5">
                        <label for="telefono" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="telefono" name="telefono" maxlength="20">
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="es_profesor" name="es_profesor" value="1">
                    <label class="form-check-label fw-medium" for="es_profesor">
                        Marcar como docente responsable del curso
                    </label>
                </div>

                <div class="p-2 px-3 rounded border small text-muted mb-3" style="background-color: var(--rf-bg-canvas);">
                    Los datos de participantes y docente se recaban bajo consentimiento legítimo y se almacenan cifrados conforme al RGPD.
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="#" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar participante</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modales :target aislados para Editar Participante -->
@foreach($cursoAcademico->alumnos as $alumno)
<div id="editAlumnoModal-{{ $alumno->id }}" class="rf-target-modal" role="dialog">
    <div class="rf-target-modal-dialog">
        <div class="rf-target-modal-header">
            <h5 class="modal-title mb-0">Editar datos del participante</h5>
            <a href="#" class="rf-target-modal-close" aria-label="Cerrar">&times;</a>
        </div>
        <div class="rf-target-modal-body">
            <form method="POST" action="{{ route('academia.editarAlumno', $alumno->id) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="curso_academico_id" value="{{ $cursoAcademico->id }}">

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label for="edit_dni_{{ $alumno->id }}" class="form-label">DNI / NIE</label>
                        <input type="text" class="form-control" id="edit_dni_{{ $alumno->id }}"
                               name="dni" value="{{ $alumno->dni }}" readonly>
                    </div>
                    <div class="col-md-7">
                        <label for="edit_nombre_{{ $alumno->id }}" class="form-label">Nombre completo</label>
                        <input type="text" class="form-control" id="edit_nombre_{{ $alumno->id }}"
                               name="nombre" value="{{ $alumno->nombre }}" maxlength="255" required>
                    </div>
                    <div class="col-md-7">
                        <label for="edit_email_{{ $alumno->id }}" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="edit_email_{{ $alumno->id }}"
                               name="email" value="{{ $alumno->email }}" required>
                    </div>
                    <div class="col-md-5">
                        <label for="edit_telefono_{{ $alumno->id }}" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="edit_telefono_{{ $alumno->id }}"
                               name="telefono" value="{{ $alumno->telefono }}" maxlength="20">
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="edit_profesor_{{ $alumno->id }}"
                           name="es_profesor" value="1" {{ $alumno->es_profesor ? 'checked' : '' }}>
                    <label class="form-check-label fw-medium" for="edit_profesor_{{ $alumno->id }}">
                        Es el docente responsable del curso
                    </label>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="#" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@push('scripts')
    <meta name="curso-academico-id" content="{{ $cursoAcademico->id ?? '' }}">
    <meta name="crear-actualizar-detalle-route" content="{{ route('academia.crearActualizarDetalle') }}">
    <script src="{{ asset('public/js/academia-detalle-curso.js?v=2') }}"></script>
@endpush
@endsection
