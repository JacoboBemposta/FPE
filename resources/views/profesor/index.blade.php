@extends('layouts.app')

@section('title', 'Mis Especialidades — Panel Docente')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Espacio Docente</span>
            <h1 class="rf-page-title">Certificados que puedo impartir</h1>
            <p class="rf-page-subtitle">Gestiona tu cartera de especialidades habilitadas y explora convocatorias próximas de academias.</p>
        </div>

        <div class="rf-toolbar-actions">
            <a href="{{ route('profesor.cursos') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i>Asignar Certificado
            </a>
            <a href="{{ route('profesor.ver_academias') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-landmark"></i>Buscar Academias y Cursos
            </a>
        </div>
    </div>

    <!-- Tabla de cursos asignados al docente -->
    @if($misCursos && count($misCursos) > 0)
        <div class="rf-table-card">
            <div class="rf-table-meta">
                <span><strong>{{ count($misCursos) }}</strong> {{ count($misCursos) === 1 ? 'certificado asignado' : 'certificados asignados' }}</span>
                <span class="small">Indica tu provincia para aparecer en las búsquedas territoriales de las academias</span>
            </div>

            <div class="table-responsive">
                <table class="table rf-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Certificado / Curso</th>
                            <th>Familia Profesional</th>
                            <th>Horas</th>
                            <th>Provincia</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($misCursos as $cursoAcademico)
                            <tr>
                                <td><span class="rf-code">{{ $cursoAcademico->curso->codigo ?? 'N/A' }}</span></td>
                                <td class="fw-medium">{{ $cursoAcademico->curso->nombre ?? 'N/A' }}</td>
                                <td class="text-muted">{{ $cursoAcademico->curso->familiaProfesional->nombre ?? '—' }}</td>
                                <td class="rf-mono small text-muted">{{ $cursoAcademico->curso->horas ? $cursoAcademico->curso->horas . ' h' : '—' }}</td>
                                <td>
                                    @if($cursoAcademico->provincia)
                                        <span class="rf-status-badge rf-status-neutral">{{ $cursoAcademico->provincia }}</span>
                                    @else
                                        <span class="rf-status-badge rf-status-warning">Sin provincia</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="rf-row-actions justify-content-end">
                                        <button type="button"
                                                class="btn rf-icon-btn edit-btn"
                                                title="Editar provincia"
                                                data-id="{{ $cursoAcademico->id }}"
                                                data-municipio="{{ $cursoAcademico->municipio }}"
                                                data-provincia="{{ $cursoAcademico->provincia }}"
                                                data-inicio="{{ $cursoAcademico->inicio }}"
                                                data-fin="{{ $cursoAcademico->fin }}">
                                            <i class="fas fa-pen"></i>
                                        </button>

                                        <form action="{{ route('profesor.curso.destroy', $cursoAcademico->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn rf-icon-btn rf-icon-btn-danger btn-delete"
                                                    title="Desvincular certificado">
                                                <i class="fas fa-trash"></i>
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
            <span class="rf-empty-icon"><i class="fas fa-chalkboard-teacher"></i></span>
            <h3>Aún no has asignado certificados a tu perfil</h3>
            <p>Selecciona los Certificados de Profesionalidad que estás cualificado para impartir para que las academias puedan encontrarte.</p>
            <a href="{{ route('profesor.cursos') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i>Explorar catálogo y asignar
            </a>
        </div>
    @endif

    <!-- Modal para editar provincia -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Actualizar provincia de disponibilidad</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="editForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <input type="hidden" id="curso_id" name="curso_id">
                        <div>
                            <label for="provincia" class="form-label">Provincia</label>
                            <input type="text" class="form-control" id="provincia" name="provincia" placeholder="Ej.: Madrid, Valencia, A Coruña...">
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
    <script src="{{ asset('public/js/profesor.js?v=2') }}"></script>
@endpush
@endsection
