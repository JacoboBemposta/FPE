@extends('layouts.app')

@section('title', 'Convocatorias de Academias — Panel Docente')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Oportunidades docentes</span>
            <h1 class="rf-page-title">Cursos Próximos a Impartir</h1>
            <p class="rf-page-subtitle">Se muestran únicamente acciones formativas programadas cuya fecha de inicio aún no ha comenzado.</p>
        </div>

        <div class="rf-toolbar-actions">
            @if(Auth::user()?->rol === 'academia')
                <a href="{{ route('academia.miscursos') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i>Volver a Mis Cursos
                </a>
            @elseif(Auth::user()?->rol === 'profesor')
                <a href="{{ route('profesor.miscursos') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i>Volver a Mis Certificados
                </a>
            @else
                <a href="{{ url()->previous() }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i>Volver
                </a>
            @endif
        </div>
    </div>

    <!-- Panel de Filtrado -->
    <form id="searchForm" method="GET" action="{{ route('profesor.ver_academias') }}" class="rf-filter-card">
        <div class="rf-filter-head">
            <span class="rf-filter-title">Filtros de búsqueda</span>
            @php
                $filtrosActivos = 0;
                if(request('curso_codigo')) $filtrosActivos++;
                if(request('curso_nombre')) $filtrosActivos++;
                if(request('nivel_cualificacion') && request('nivel_cualificacion') != 'todos') $filtrosActivos++;
                if(request('provincia')) $filtrosActivos++;
                if(request('municipio')) $filtrosActivos++;
                if(request('docente_asignado') && request('docente_asignado') != 'todos') $filtrosActivos++;
            @endphp
            @if($filtrosActivos > 0)
                <span class="rf-status-badge rf-status-neutral">{{ $filtrosActivos }} {{ $filtrosActivos === 1 ? 'filtro activo' : 'filtros activos' }}</span>
            @endif
        </div>

        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label for="codigoInput" class="form-label">Código</label>
                <input type="text" name="curso_codigo" class="form-control form-control-sm" id="codigoInput" placeholder="Ej.: ADGD0108" value="{{ request('curso_codigo') }}">
            </div>
            <div class="col-12 col-md-4">
                <label for="nombreCursoInput" class="form-label">Nombre del curso</label>
                <input type="text" name="curso_nombre" class="form-control form-control-sm" id="nombreCursoInput" placeholder="Buscar por denominación..." value="{{ request('curso_nombre') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="nivelCualificacionSelect" class="form-label">Nivel de cualificación</label>
                <select name="nivel_cualificacion" class="form-select form-select-sm" id="nivelCualificacionSelect">
                    <option value="todos" {{ request('nivel_cualificacion', 'todos') == 'todos' ? 'selected' : '' }}>Todos los niveles</option>
                    <option value="1" {{ request('nivel_cualificacion') == '1' ? 'selected' : '' }}>Nivel 1</option>
                    <option value="2" {{ request('nivel_cualificacion') == '2' ? 'selected' : '' }}>Nivel 2</option>
                    <option value="3" {{ request('nivel_cualificacion') == '3' ? 'selected' : '' }}>Nivel 3</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label for="docenteAsignadoSelect" class="form-label">Estado docente</label>
                <select name="docente_asignado" class="form-select form-select-sm" id="docenteAsignadoSelect">
                    <option value="todos" {{ request('docente_asignado', 'todos') == 'todos' ? 'selected' : '' }}>Todos los cursos</option>
                    <option value="sin" {{ request('docente_asignado') == 'sin' ? 'selected' : '' }}>Sin docente asignado</option>
                    <option value="con" {{ request('docente_asignado') == 'con' ? 'selected' : '' }}>Con docente asignado</option>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label for="provinciaInput" class="form-label">Provincia</label>
                <input type="text" name="provincia" class="form-control form-control-sm" id="provinciaInput" placeholder="Provincia" value="{{ request('provincia') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="municipioInput" class="form-label">Municipio</label>
                <input type="text" name="municipio" class="form-control form-control-sm" id="municipioInput" placeholder="Municipio" value="{{ request('municipio') }}">
            </div>
            <div class="col-6 col-md-2">
                <label for="perPageSelect" class="form-label">Resultados</label>
                <select name="per_page" class="form-select form-select-sm" id="perPageSelect">
                    <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10 por pág.</option>
                    <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25 por pág.</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 por pág.</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 por pág.</option>
                </select>
            </div>
            <div class="col-6 col-md-4 d-flex justify-content-end gap-2 mt-2 mt-md-0">
                <button type="button" id="clearBtn" data-clear-url="{{ route('profesor.ver_academias') }}" class="btn btn-secondary btn-sm">
                    Limpiar
                </button>
                <button type="submit" class="btn btn-primary btn-sm px-3">
                    <i class="fas fa-search"></i>Buscar
                </button>
            </div>
        </div>
    </form>

    <!-- Tabla de Convocatorias -->
    <div class="rf-table-card">
        <div class="rf-table-meta">
            <span>
                Mostrando <strong>{{ $cursosAcademicos->firstItem() ?? 0 }}–{{ $cursosAcademicos->lastItem() ?? 0 }}</strong>
                de <strong>{{ $cursosAcademicos->total() ?? 0 }}</strong> cursos disponibles
            </span>
        </div>

        <div class="table-responsive">
            <table class="table rf-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Certificado / Curso</th>
                        <th>Nivel</th>
                        <th>Municipio</th>
                        <th>Provincia</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Docente</th>
                        <th class="text-end">Candidatura</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cursosAcademicos as $cursoAcademico)
                        @php
                            $nivel = '';
                            if(isset($cursoAcademico->cualificacion)) {
                                $ultimoDigito = substr($cursoAcademico->cualificacion, -1);
                                if(in_array($ultimoDigito, ['1', '2', '3'])) {
                                    $nivel = $ultimoDigito;
                                }
                            }
                        @endphp
                        <tr>
                            <td><span class="rf-code">{{ $cursoAcademico->curso_codigo ?? 'N/A' }}</span></td>
                            <td class="fw-medium" style="max-width: 280px;">
                                <div class="text-truncate" title="{{ $cursoAcademico->curso_nombre ?? 'N/A' }}">
                                    {{ $cursoAcademico->curso_nombre ?? 'N/A' }}
                                </div>
                            </td>
                            <td>
                                @if($nivel)
                                    <span class="rf-status-badge rf-status-neutral">Nivel {{ $nivel }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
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
                                @if($cursoAcademico->docente_nombre)
                                    <span class="rf-status-badge rf-status-success">Asignado</span>
                                @else
                                    <span class="rf-status-badge rf-status-warning">Vacante</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($cursoAcademico->ya_enviado_cv)
                                    <span class="rf-status-badge rf-status-success">
                                        <i class="fas fa-check"></i>Enviada
                                    </span>
                                @else
                                    <button type="button"
                                            class="btn btn-primary btn-sm contact-btn"
                                            data-academia-id="{{ $cursoAcademico->academia_id ?? '' }}"
                                            data-academia-nombre="{{ $cursoAcademico->academia_nombre ?? 'N/A' }}"
                                            data-curso-acad-id="{{ $cursoAcademico->curso_acad_id ?? '' }}"
                                            data-curso-nombre="{{ $cursoAcademico->curso_nombre ?? 'N/A' }}"
                                            data-municipio="{{ $cursoAcademico->municipio ?? 'N/A' }}"
                                            data-inicio="{{ $cursoAcademico->inicio ? \Carbon\Carbon::parse($cursoAcademico->inicio)->format('d/m/Y') : 'N/A' }}"
                                            data-fin="{{ $cursoAcademico->fin ? \Carbon\Carbon::parse($cursoAcademico->fin)->format('d/m/Y') : 'N/A' }}">
                                        <i class="fas fa-paper-plane"></i>Postularme
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                No se encontraron convocatorias próximas con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($cursosAcademicos->hasPages())
            @php
                $current = $cursosAcademicos->currentPage();
                $last = $cursosAcademicos->lastPage();
                $start = max(1, $current - 2);
                $end = min($last, $current + 2);
            @endphp
            <div class="rf-pagination-bar">
                <div class="text-muted">
                    Página <strong>{{ $current }}</strong> de <strong>{{ $last }}</strong>
                </div>

                <nav aria-label="Paginación de convocatorias">
                    <ul class="pagination mb-0">
                        <li class="page-item {{ $cursosAcademicos->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $cursosAcademicos->previousPageUrl() }}" aria-label="Anterior">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>

                        @if($start > 1)
                            <li class="page-item"><a class="page-link" href="{{ $cursosAcademicos->url(1) }}">1</a></li>
                            @if($start > 2)
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            @endif
                        @endif

                        @for($i = $start; $i <= $end; $i++)
                            <li class="page-item {{ $i == $current ? 'active' : '' }}">
                                <a class="page-link" href="{{ $cursosAcademicos->url($i) }}">{{ $i }}</a>
                            </li>
                        @endfor

                        @if($end < $last)
                            @if($end < $last - 1)
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            @endif
                            <li class="page-item"><a class="page-link" href="{{ $cursosAcademicos->url($last) }}">{{ $last }}</a></li>
                        @endif

                        <li class="page-item {{ !$cursosAcademicos->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $cursosAcademicos->nextPageUrl() }}" aria-label="Siguiente">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>

                <form method="GET" action="{{ route('profesor.ver_academias') }}" class="d-flex align-items-center gap-2">
                    <span class="text-muted">Ir a:</span>
                    <input type="hidden" name="curso_codigo" value="{{ request('curso_codigo') }}">
                    <input type="hidden" name="curso_nombre" value="{{ request('curso_nombre') }}">
                    <input type="hidden" name="nivel_cualificacion" value="{{ request('nivel_cualificacion', 'todos') }}">
                    <input type="hidden" name="provincia" value="{{ request('provincia') }}">
                    <input type="hidden" name="municipio" value="{{ request('municipio') }}">
                    <input type="hidden" name="docente_asignado" value="{{ request('docente_asignado', 'todos') }}">
                    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">

                    <input type="number"
                           name="page"
                           class="form-control form-control-sm"
                           style="width: 72px;"
                           min="1"
                           max="{{ $last }}"
                           value="{{ $current }}">
                    <button type="submit" class="btn btn-sm btn-secondary">Ir</button>
                </form>
            </div>
        @endif
    </div>
</div>

<!-- Modal de Candidatura Docente -->
<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contactModalLabel">Enviar candidatura docente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="contactForm" method="POST" action="{{ route('profesor.enviar_candidatura') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="curso_acad_id" id="cursoAcadIdInput">
                <input type="email" class="form-control" id="recipientEmail" name="email" value="" hidden>

                <div class="modal-body">
                    <div class="p-3 rounded border mb-3" style="background-color: var(--rf-bg-canvas);">
                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <div><span class="text-muted">Academia:</span> <strong id="modalAcademiaNombre">-</strong></div>
                                <div><span class="text-muted">Curso:</span> <strong id="modalCursoNombre">-</strong></div>
                            </div>
                            <div class="col-md-6">
                                <div><span class="text-muted">Municipio:</span> <strong id="modalMunicipio">-</strong></div>
                                <div><span class="text-muted">Fechas previstas:</span> <strong id="modalFechas">-</strong></div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="emailSubject" class="form-label">Asunto</label>
                        <input type="text" class="form-control" id="emailSubject" name="subject" value="Candidatura Docente">
                    </div>

                    <div class="mb-3">
                        <label for="emailMessage" class="form-label">Mensaje de presentación</label>
                        <textarea class="form-control" id="emailMessage" name="message" rows="7" required></textarea>
                    </div>

                    <div>
                        <label for="cvAttachment" class="form-label">Adjuntar currículum (opcional)</label>
                        <input type="file" class="form-control" id="cvAttachment" name="attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                        <small class="text-muted" style="font-size: 0.78rem;">
                            Formatos admitidos: PDF, DOC, DOCX, JPG, PNG · Tamaño máximo: 10 MB.
                        </small>
                        <div id="filePreview" class="mt-2" style="display: none;">
                            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded border small" style="background-color: var(--rf-info-bg);">
                                <i class="fas fa-paperclip text-primary"></i>
                                <span id="fileName" class="fw-medium"></span>
                                <button type="button" class="btn btn-sm p-0 border-0 text-danger ms-1" id="removeAttachmentBtn" aria-label="Quitar archivo">
                                    <i class="fas fa-xmark"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>Enviar candidatura
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<meta name="sistema-suscripciones-activo" content="{{ $sistema_suscripciones_activo ?? 'false' }}">

@push('scripts')
    <script src="{{ asset('public/js/profesor.js?v=2') }}"></script>
@endpush
@endsection
