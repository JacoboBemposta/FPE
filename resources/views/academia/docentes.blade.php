@extends('layouts.app')

@section('title', 'Docentes Disponibles — Panel Academia')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Selección de profesorado</span>
            <h1 class="rf-page-title">Docentes Disponibles</h1>
            <p class="rf-page-subtitle">Localiza formadores habilitados por código de Certificado de Profesionalidad y provincia.</p>
        </div>

        <div class="rf-toolbar-actions">
            <a href="{{ route('academia.miscursos') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>Volver a Mis Cursos
            </a>
        </div>
    </div>

    <!-- Panel de Filtrado -->
    <form id="searchForm" method="GET" action="{{ route('academia.ver_docentes') }}" class="rf-filter-card">
        <div class="rf-filter-head">
            <span class="rf-filter-title">Filtros de búsqueda</span>
        </div>

        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label for="codigoInput" class="form-label">Código</label>
                <input type="text" name="codigo" class="form-control form-control-sm" id="codigoInput" placeholder="Ej.: ADGD0108" value="{{ request('codigo') }}">
            </div>
            <div class="col-12 col-md-4">
                <label for="nombreInput" class="form-label">Nombre del certificado</label>
                <input type="text" name="nombre" class="form-control form-control-sm" id="nombreInput" placeholder="Buscar curso..." value="{{ request('nombre') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="docenteInput" class="form-label">Docente</label>
                <input type="text" name="docente_nombre" class="form-control form-control-sm" id="docenteInput" placeholder="Nombre del docente" value="{{ request('docente_nombre') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="provinciaInput" class="form-label">Provincia</label>
                <input type="text" name="provincia" class="form-control form-control-sm" id="provinciaInput" placeholder="Provincia" value="{{ request('provincia') }}">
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
            <div class="col-6 col-md-10 d-flex justify-content-end gap-2 mt-2 mt-md-0">
                <button type="button" id="clearBtn" data-clear-url="{{ route('academia.ver_docentes') }}" class="btn btn-secondary btn-sm">
                    Limpiar
                </button>
                <button type="submit" class="btn btn-primary btn-sm px-3">
                    <i class="fas fa-search"></i>Buscar
                </button>
            </div>
        </div>
    </form>

    <!-- Tabla de Docentes -->
    <div class="rf-table-card">
        <div class="rf-table-meta">
            <span>
                Mostrando <strong>{{ $docentesConCursos->firstItem() ?? 0 }}–{{ $docentesConCursos->lastItem() ?? 0 }}</strong>
                de <strong>{{ $docentesConCursos->total() ?? 0 }}</strong> registros
            </span>
        </div>

        <div class="table-responsive">
            <table class="table rf-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Certificado / Curso</th>
                        <th>Docente</th>
                        <th>Provincia</th>
                        <th class="text-end">Contacto</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($docentesConCursos as $docente)
                        <tr>
                            <td><span class="rf-code">{{ $docente->curso_codigo }}</span></td>
                            <td class="fw-medium">{{ $docente->curso_nombre }}</td>
                            <td>{{ $docente->docente_nombre }}</td>
                            <td class="text-muted">{{ $docente->provincia ?? '—' }}</td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-primary btn-sm contact-btn"
                                        data-docente-id="{{ $docente->docente_id }}"
                                        data-docente-nombre="{{ $docente->docente_nombre }}"
                                        data-curso-codigo="{{ $docente->curso_codigo }}"
                                        data-curso-nombre="{{ $docente->curso_nombre }}"
                                        data-provincia="{{ $docente->provincia ?? 'N/A' }}">
                                    <i class="fas fa-envelope"></i>Contactar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                No se encontraron docentes disponibles con los criterios indicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($docentesConCursos->hasPages())
            @php
                $queryParams = request()->except('page');
                if (!function_exists('paginationUrl')) {
                    function paginationUrl($paginator, $page, $params) {
                        if ($page === null) return '#';
                        $url = $paginator->url($page);
                        if (!empty($params)) {
                            $separator = (strpos($url, '?') === false) ? '?' : '&';
                            $url .= $separator . http_build_query($params);
                        }
                        return $url;
                    }
                }
                $current = $docentesConCursos->currentPage();
                $last = $docentesConCursos->lastPage();
                $start = max(1, $current - 2);
                $end = min($last, $current + 2);
            @endphp

            <div class="rf-pagination-bar">
                <div class="text-muted">
                    Página <strong>{{ $current }}</strong> de <strong>{{ $last }}</strong>
                </div>

                <nav aria-label="Paginación de docentes">
                    <ul class="pagination mb-0">
                        <li class="page-item {{ $docentesConCursos->onFirstPage() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ paginationUrl($docentesConCursos, $current - 1, $queryParams) }}" aria-label="Anterior">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>

                        @if($start > 1)
                            <li class="page-item"><a class="page-link" href="{{ paginationUrl($docentesConCursos, 1, $queryParams) }}">1</a></li>
                            @if($start > 2)
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            @endif
                        @endif

                        @for($i = $start; $i <= $end; $i++)
                            <li class="page-item {{ $i == $current ? 'active' : '' }}">
                                <a class="page-link" href="{{ paginationUrl($docentesConCursos, $i, $queryParams) }}">{{ $i }}</a>
                            </li>
                        @endfor

                        @if($end < $last)
                            @if($end < $last - 1)
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            @endif
                            <li class="page-item"><a class="page-link" href="{{ paginationUrl($docentesConCursos, $last, $queryParams) }}">{{ $last }}</a></li>
                        @endif

                        <li class="page-item {{ !$docentesConCursos->hasMorePages() ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ paginationUrl($docentesConCursos, $current + 1, $queryParams) }}" aria-label="Siguiente">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>

                <form method="GET" action="{{ route('academia.ver_docentes') }}" class="d-flex align-items-center gap-2">
                    <span class="text-muted">Ir a:</span>
                    @foreach(request()->except(['page', '_token']) as $key => $value)
                        @if($value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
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

<!-- Modal de Contacto con Docente -->
<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contactModalLabel">Contactar con docente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="contactForm" method="POST" action="{{ route('academia.enviar_mensaje_docente') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="p-3 rounded border mb-3" style="background-color: var(--rf-bg-canvas);">
                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <div><span class="text-muted">Docente:</span> <strong id="modalDocenteNombre">-</strong></div>
                                <div><span class="text-muted">Curso:</span> <strong id="modalCursoNombre">-</strong></div>
                            </div>
                            <div class="col-md-6">
                                <div><span class="text-muted">Código:</span> <span class="rf-code" id="modalCursoCodigo">-</span></div>
                                <div class="mt-1"><span class="text-muted">Provincia:</span> <strong id="modalProvincia">-</strong></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="recipientEmail" class="form-label">Destinatario</label>
                            <input type="email" class="form-control" id="recipientEmail" name="email" value="" required>
                        </div>
                        <div class="col-md-6">
                            <label for="emailSubject" class="form-label">Asunto</label>
                            <input type="text" class="form-control" id="emailSubject" name="subject" value="Oferta de trabajo como docente" readonly>
                        </div>
                    </div>

                    <div>
                        <label for="emailMessage" class="form-label">Mensaje</label>
                        <textarea class="form-control" id="emailMessage" name="message" rows="7" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>Enviar mensaje
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
    <meta name="academia-nombre" content="{{ Auth::user()->ident ?? Auth::user()->name ?? '' }}">
    <meta name="suscripcion-planes-url" content="{{ route('suscripcion.planes') }}">
    <script src="{{ asset('public/js/academia-docentes.js?v=2') }}"></script>
@endpush
@endsection
