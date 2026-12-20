@extends('layouts.app')

@section('title', 'Mis Cursos Formativos — Panel Academia')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera de Panel -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Espacio de Academia</span>
            <h1 class="rf-page-title">Mis Cursos Formativos</h1>
            <p class="rf-page-subtitle">Administra tus certificados programados, participantes, calificaciones y docentes.</p>
        </div>

        <div class="rf-toolbar-actions">
            <a href="{{ route('academia.cursos') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i>Asignar Curso
            </a>
            <a href="{{ route('academia.ver_docentes') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-chalkboard-teacher"></i>Buscar Docente
            </a>
            <a href="{{ route('academia.cursos_archivados') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-box-archive"></i>Archivados
            </a>
        </div>
    </div>

    <!-- Tabla de cursos -->
    @if($misCursos && count($misCursos) > 0)
        <div class="rf-table-card">
            <div class="rf-table-meta">
                <span><strong>{{ count($misCursos) }}</strong> {{ count($misCursos) === 1 ? 'curso activo' : 'cursos activos' }}</span>
                <span class="small">Selecciona «Ver detalle» para gestionar módulos, alumnado y actas</span>
            </div>

            <div class="table-responsive">
                <table class="table rf-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Certificado / Curso</th>
                            <th>Municipio</th>
                            <th>Provincia</th>
                            <th>Inicio</th>
                            <th>Fin</th>
                            <th>Docente</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($misCursos as $cursoAcademico)
                            @php
                                $docente = $cursoAcademico->alumnos
                                    ->where('es_profesor', 1)
                                    ->first();
                            @endphp
                            <tr>
                                <td>
                                    <span class="rf-code">{{ $cursoAcademico->curso->codigo ?? 'N/A' }}</span>
                                </td>
                                <td style="max-width: 300px;" class="fw-medium" title="{{ $cursoAcademico->curso->nombre ?? 'N/A' }}">
                                    <div class="text-truncate">{{ $cursoAcademico->curso->nombre ?? 'N/A' }}</div>
                                </td>
                                <td class="text-muted">{{ $cursoAcademico->municipio ?: '—' }}</td>
                                <td class="text-muted">{{ $cursoAcademico->provincia ?: '—' }}</td>
                                <td class="rf-mono small text-muted">
                                    {{ $cursoAcademico->inicio ? \Carbon\Carbon::parse($cursoAcademico->inicio)->format('d/m/Y') : '—' }}
                                </td>
                                <td class="rf-mono small text-muted">
                                    {{ $cursoAcademico->fin ? \Carbon\Carbon::parse($cursoAcademico->fin)->format('d/m/Y') : '—' }}
                                </td>
                                <td>
                                    @if($docente)
                                        <span class="rf-status-badge rf-status-success">
                                            {{ $docente->nombre }}
                                        </span>
                                    @else
                                        <span class="rf-status-badge rf-status-warning">
                                            Sin asignar
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="rf-row-actions justify-content-end">
                                        <a href="{{ route('academia.detalleCurso', $cursoAcademico->id) }}"
                                           class="btn rf-icon-btn"
                                           title="Ver módulos, participantes y calificaciones">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <button type="button"
                                                class="btn rf-icon-btn edit-btn"
                                                title="Editar ubicación y fechas"
                                                data-id="{{ $cursoAcademico->id }}"
                                                data-municipio="{{ $cursoAcademico->municipio }}"
                                                data-provincia="{{ $cursoAcademico->provincia }}"
                                                data-inicio="{{ $cursoAcademico->inicio }}"
                                                data-fin="{{ $cursoAcademico->fin }}"
                                                data-route="{{ route('academia.curso_academico.update', $cursoAcademico->id) }}">
                                            <i class="fas fa-pen"></i>
                                        </button>

                                        <form action="{{ route('academia.curso_academico.archive', $cursoAcademico->id) }}"
                                              method="POST"
                                              class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit"
                                                    class="btn rf-icon-btn rf-icon-btn-warning btn-warning"
                                                    title="Archivar curso">
                                                <i class="fas fa-box-archive"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rf-empty-state">
            <span class="rf-empty-icon"><i class="fas fa-folder-open"></i></span>
            <h3>Aún no tienes cursos asignados</h3>
            <p>Incorpora Certificados de Profesionalidad desde el catálogo oficial para comenzar a programar fechas y participantes.</p>
            <a href="{{ route('academia.cursos') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i>Asignar primer curso
            </a>
        </div>
    @endif

    <!-- Modal para editar curso -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Editar convocatoria del curso</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <form id="editForm" method="POST" action="">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        <input type="hidden" id="curso_id" name="curso_id">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="municipio" class="form-label">Municipio</label>
                                <input type="text" class="form-control" id="municipio" name="municipio" placeholder="Ej.: Sevilla">
                            </div>

                            <div class="col-md-6">
                                <label for="provincia" class="form-label">Provincia</label>
                                <input type="text" class="form-control" id="provincia" name="provincia" placeholder="Ej.: Sevilla">
                            </div>

                            <div class="col-md-6">
                                <label for="inicio" class="form-label">Fecha de inicio</label>
                                <input type="date" class="form-control" id="inicio" name="inicio">
                            </div>

                            <div class="col-md-6">
                                <label for="fin" class="form-label">Fecha de fin</label>
                                <input type="date" class="form-control" id="fin" name="fin">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@push('scripts')
    <script src="{{ asset('public/js/academia-mis-cursos.js') }}"></script>
@endpush
@endsection
