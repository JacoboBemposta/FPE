@extends('layouts.app')

@section('title', 'Catálogo de Certificados Disponibles — RedFPE')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Repertorio oficial FPE</span>
            <h1 class="rf-page-title">Certificados Disponibles para Asignar</h1>
            <p class="rf-page-subtitle">Explora las Familias Profesionales y vincula los cursos a tu perfil activo.</p>
        </div>

        <div class="rf-toolbar-actions">
            @if(Auth::user()?->rol === 'academia')
                <a href="{{ route('academia.miscursos') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i>Volver a Mis Cursos
                </a>
            @elseif(Auth::user()?->rol === 'profesor')
                <a href="{{ route('profesor.miscursos') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i>Volver a Mis Cursos
                </a>
            @else
                <a href="{{ url()->previous() }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i>Volver
                </a>
            @endif
        </div>
    </div>

    <!-- Barra de filtrado rápido en cliente -->
    <div class="rf-filter-card">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="filtroCursoTexto" class="form-label">Buscar por código o denominación</label>
                <div class="rf-input-group">
                    <i class="fas fa-search rf-input-icon" aria-hidden="true"></i>
                    <input type="text" id="filtroCursoTexto" class="form-control form-control-sm" placeholder="Ej.: ADGD0108, Gestión contable...">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <label for="filtroFamiliaSelect" class="form-label">Familia Profesional</label>
                <select id="filtroFamiliaSelect" class="form-select form-select-sm">
                    <option value="">Todas las familias profesionales</option>
                    @foreach($familias_profesionales as $familia)
                        <option value="{{ $familia->id }}">{{ $familia->codigo }} — {{ $familia->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex justify-content-md-end gap-2 mt-2 mt-md-0">
                <button type="button" id="toggleAllFamiliasBtn" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-expand-alt me-1"></i>Expandir todo
                </button>
                <button type="button" id="limpiarFiltroCursosBtn" class="btn btn-secondary btn-sm">
                    Limpiar
                </button>
            </div>
        </div>
    </div>

    <!-- Acordeón de Familias Profesionales -->
    <div class="accordion d-flex flex-column gap-2" id="familiasAccordion">
        @foreach($familias_profesionales as $familia)
            <div class="card family-card-modern" data-familia-id="{{ $familia->id }}">
                <div class="card-header family-header-modern p-0" id="familiaHeading{{ $familia->id }}">
                    <h2 class="mb-0">
                        <button class="btn btn-link d-flex justify-content-between align-items-center p-3 w-100 collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#familiaCollapse{{ $familia->id }}"
                                aria-expanded="false"
                                aria-controls="familiaCollapse{{ $familia->id }}">
                            <span class="d-flex align-items-center gap-2">
                                <span class="rf-code">{{ $familia->codigo }}</span>
                                <span>{{ $familia->nombre }}</span>
                            </span>
                            <span class="d-flex align-items-center gap-2">
                                <span class="rf-status-badge rf-status-neutral">{{ $familia->cursos->count() }} cursos</span>
                                <i class="fas fa-chevron-down accordion-icon-modern"></i>
                            </span>
                        </button>
                    </h2>
                </div>

                <div id="familiaCollapse{{ $familia->id }}"
                     class="collapse accordion-collapse"
                     aria-labelledby="familiaHeading{{ $familia->id }}"
                     data-bs-parent="#familiasAccordion">
                    <div class="card-body p-3" style="background-color: var(--rf-bg-canvas);">
                        <div class="row g-2">
                            @foreach($familia->cursos as $curso)
                                <div class="col-12 col-lg-6 course-item-col" data-course-search="{{ strtolower($curso->codigo . ' ' . $curso->nombre) }}">
                                    <div class="card course-card-modern h-100 mb-0">
                                        <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between gap-3">
                                            <div>
                                                <div class="mb-1">
                                                    <span class="rf-code me-1">{{ $curso->codigo }}</span>
                                                    <span class="fw-semibold small text-dark">{{ $curso->nombre }}</span>
                                                </div>
                                                <div class="text-muted" style="font-size: 0.78rem;">
                                                    <span><i class="far fa-clock me-1"></i>{{ $curso->horas }} h</span>
                                                    @if(isset($curso->modulos) && $curso->modulos->count() > 0)
                                                        <span class="ms-2">· {{ $curso->modulos->count() }} módulos</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <form action="{{ Auth::user()?->rol == 'academia'
                                                    ? route('academia.asignar_curso', $curso->id)
                                                    : route('profesor.asignar_curso', $curso->id) }}"
                                                  method="POST"
                                                  class="m-0 flex-shrink-0">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm text-nowrap">
                                                    <i class="fas fa-plus"></i>Asignar
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

</div>

@push('scripts')
    <script src="{{ asset('public/js/academia-cursos.js?v=2') }}"></script>
@endpush
@endsection
