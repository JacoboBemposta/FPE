@extends('layouts.app')

@section('title', 'Cursos Archivados — Panel Academia')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Histórico académico</span>
            <h1 class="rf-page-title">Cursos Archivados</h1>
            <p class="rf-page-subtitle">Consulta tus convocatorias archivadas, restáuralas al panel activo o elimínalas definitivamente.</p>
        </div>

        <div class="rf-toolbar-actions">
            <a href="{{ route('academia.miscursos') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>Volver a Mis Cursos
            </a>
        </div>
    </div>

    @if($cursosArchivados && count($cursosArchivados) > 0)
        <div class="rf-table-card">
            <div class="rf-table-meta">
                <span>Total en archivo: <strong>{{ $cursosArchivados->count() }}</strong></span>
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
                            <th>Archivado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cursosArchivados as $cursoAcademico)
                            @php
                                $docente = $cursoAcademico->alumnos->where('es_profesor', 1)->first();
                            @endphp
                            <tr>
                                <td><span class="rf-code">{{ $cursoAcademico->curso->codigo ?? 'N/A' }}</span></td>
                                <td style="max-width: 280px;" class="fw-medium" title="{{ $cursoAcademico->curso->nombre ?? 'N/A' }}">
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
                                        <span class="rf-status-badge rf-status-neutral">{{ $docente->nombre }}</span>
                                    @else
                                        <span class="text-muted small">Sin asignar</span>
                                    @endif
                                </td>
                                <td class="rf-mono small text-muted">
                                    @if($cursoAcademico->archivado_en)
                                        {{ \Carbon\Carbon::parse($cursoAcademico->archivado_en)->format('d/m/Y') }}
                                    @else
                                        <span class="rf-status-badge rf-status-neutral">Archivado</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="rf-row-actions justify-content-end">
                                        <form action="{{ route('academia.curso_academico.restore', $cursoAcademico->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit"
                                                    class="btn rf-icon-btn rf-icon-btn-success btn-restore"
                                                    title="Restaurar curso a Mis Cursos">
                                                <i class="fas fa-rotate-left"></i>
                                            </button>
                                        </form>

                                        <form action="{{ route('academia.curso_academico.destroy', $cursoAcademico->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn rf-icon-btn rf-icon-btn-danger btn-delete"
                                                    title="Eliminar curso definitivamente">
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
            <span class="rf-empty-icon"><i class="fas fa-box-archive"></i></span>
            <h3>No tienes cursos archivados</h3>
            <p>Las acciones formativas finalizadas que archives desde tu panel principal se conservarán en esta sección.</p>
            <a href="{{ route('academia.miscursos') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>Volver a Mis Cursos
            </a>
        </div>
    @endif

</div>

@push('scripts')
    <script src="{{ asset('public/js/academia.js?v=2') }}"></script>
@endpush
@endsection
