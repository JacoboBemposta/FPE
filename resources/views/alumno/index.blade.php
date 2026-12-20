@extends('layouts.app')

@section('title', 'Buscador de Cursos Oficiales — Panel Alumno')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Oferta Formativa FPE</span>
            <h1 class="rf-page-title">Cursos Académicos Disponibles</h1>
            <p class="rf-page-subtitle">Explora convocatorias por localidad o Familia Profesional y solicita información directamente a la academia.</p>
        </div>

        <div class="rf-toolbar-actions">
            <a href="{{ asset('pdfs/certificados.html') }}"
               target="_blank"
               rel="noopener"
               class="btn btn-outline-primary btn-sm">
                <i class="fas fa-book-open"></i>Catálogo de certificados ↗
            </a>
            <a href="{{ route('home') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>Inicio
            </a>
        </div>
    </div>

    <!-- Panel de Filtrado -->
    <form id="searchForm" method="GET" action="{{ route('alumno.index') }}" class="rf-filter-card">
        <div class="rf-filter-head">
            <span class="rf-filter-title">Filtros de búsqueda</span>
        </div>

        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label for="codigoInput" class="form-label">Código</label>
                <input type="text" name="curso_codigo" class="form-control form-control-sm" id="codigoInput" placeholder="Ej.: ADGD0108" value="{{ request('curso_codigo') }}">
            </div>
            <div class="col-12 col-md-4">
                <label for="nombreCursoInput" class="form-label">Nombre del curso</label>
                <input type="text" name="curso_nombre" class="form-control form-control-sm" id="nombreCursoInput" placeholder="Denominación del certificado" value="{{ request('curso_nombre') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="academiaInput" class="form-label">Academia</label>
                <input type="text" name="academia_nombre" class="form-control form-control-sm" id="academiaInput" placeholder="Centro formativo" value="{{ request('academia_nombre') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="familiaSelect" class="form-label">Familia Profesional</label>
                <select name="familia" class="form-select form-select-sm" id="familiaSelect">
                    <option value="">Todas las familias</option>
                    @foreach($familias as $familia)
                        <option value="{{ $familia->id }}" {{ request('familia') == $familia->id ? 'selected' : '' }}>
                            {{ $familia->nombre }}
                        </option>
                    @endforeach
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
                <button type="button" id="clearBtn" class="btn btn-secondary btn-sm">
                    Limpiar
                </button>
                <button type="submit" class="btn btn-primary btn-sm px-3">
                    <i class="fas fa-search"></i>Buscar
                </button>
            </div>
        </div>
    </form>

    <!-- Tabla de Cursos Académicos -->
    <div class="rf-table-card">
        <div class="rf-table-meta">
            <span>
                Mostrando <strong>{{ $cursosAcademicos->firstItem() ?? 0 }}–{{ $cursosAcademicos->lastItem() ?? 0 }}</strong>
                de <strong>{{ $cursosAcademicos->total() ?? 0 }}</strong> cursos encontrados
            </span>
        </div>

        <div class="table-responsive">
            <table class="table rf-table">
                <thead>
                    <tr>
                        <th>Academia</th>
                        <th>Código</th>
                        <th>Certificado / Curso</th>
                        <th>Municipio</th>
                        <th>Provincia</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Familia</th>
                        <th class="text-end">Solicitud</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cursosAcademicos as $cursoAcademico)
                        <tr>
                            <td class="fw-medium">{{ $cursoAcademico->academia->name ?? 'N/A' }}</td>
                            <td><span class="rf-code">{{ $cursoAcademico->curso->codigo ?? 'N/A' }}</span></td>
                            <td style="max-width: 260px;">
                                <div class="text-truncate" title="{{ $cursoAcademico->curso->nombre ?? 'N/A' }}">
                                    {{ $cursoAcademico->curso->nombre ?? 'N/A' }}
                                </div>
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
                                <span class="rf-status-badge rf-status-neutral">
                                    {{ Str::limit($cursoAcademico->curso->familiaProfesional->nombre ?? '—', 24) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-primary btn-sm contact-btn"
                                        data-academia-id="{{ $cursoAcademico->academia->id ?? '' }}"
                                        data-academia-nombre="{{ $cursoAcademico->academia->name ?? 'N/A' }}"
                                        data-curso-nombre="{{ $cursoAcademico->curso->nombre ?? 'N/A' }}"
                                        data-municipio="{{ $cursoAcademico->municipio ?? 'N/A' }}"
                                        data-inicio="{{ $cursoAcademico->inicio ? \Carbon\Carbon::parse($cursoAcademico->inicio)->format('d/m/Y') : 'N/A' }}"
                                        data-fin="{{ $cursoAcademico->fin ? \Carbon\Carbon::parse($cursoAcademico->fin)->format('d/m/Y') : 'N/A' }}">
                                    <i class="fas fa-envelope"></i>Contactar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                No se encontraron cursos disponibles con los filtros actuales.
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

                <nav aria-label="Paginación de cursos">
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

                <form method="GET" action="{{ route('alumno.index') }}" class="d-flex align-items-center gap-2">
                    <span class="text-muted">Ir a:</span>
                    @foreach(request()->except('page') as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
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

<!-- Modal de Contacto para Alumno -->
<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contactModalLabel">Solicitar información a la academia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="contactForm" method="POST" action="{{ route('alumno.academia.enviar_email') }}">
                @csrf
                <input type="hidden" name="academia_id" id="academia_id" value="">

                <div class="modal-body">
                    <div class="p-3 rounded border mb-3" style="background-color: var(--rf-bg-canvas);">
                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <div><span class="text-muted">Academia:</span> <strong id="modalAcademiaNombre">-</strong></div>
                                <div><span class="text-muted">Curso:</span> <strong id="modalCursoNombre">-</strong></div>
                            </div>
                            <div class="col-md-6">
                                <div><span class="text-muted">Municipio:</span> <strong id="modalMunicipio">-</strong></div>
                                <div><span class="text-muted">Fechas:</span> <strong id="modalFechas">-</strong></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="recipientEmail" class="form-label">Correo de la academia</label>
                            <input type="email" class="form-control" id="recipientEmail" name="email" value="" required>
                        </div>
                        <div class="col-md-6">
                            <label for="emailSubject" class="form-label">Asunto</label>
                            <input type="text" class="form-control" id="emailSubject" name="asunto" value="" required>
                        </div>
                    </div>

                    <div>
                        <label for="emailMessage" class="form-label">Mensaje</label>
                        <textarea class="form-control" id="emailMessage" name="mensaje" rows="7" required></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>Enviar consulta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('public/js/alumno.js?v=2') }}"></script>
@endpush
@endsection
