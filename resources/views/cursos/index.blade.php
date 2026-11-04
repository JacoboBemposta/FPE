@extends('layouts.app')

@section('content')

<div class="container py-4">
    <!-- Header moderno -->
    <div class="page-header-modern bg-primary rounded-3 p-4 mb-4 shadow-sm">
        <h1 class="text-white mb-2">Cursos Disponibles para Asignar</h1>
        <p class="text-white-50 mb-0">Explora y selecciona entre todas las opciones formativas disponibles</p>
    </div>

    <!-- Panel de filtro rápido compacto -->
    <div class="filter-panel p-3 mb-4 shadow-sm">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="filtroCursoTexto" class="form-label small fw-semibold text-secondary mb-1">
                    <i class="fas fa-search text-primary me-1"></i>Buscar por código o nombre del curso
                </label>
                <input type="text" id="filtroCursoTexto" class="form-control form-control-sm" placeholder="Ej: ADGD0108, Gestión contable...">
            </div>
            <div class="col-12 col-md-4">
                <label for="filtroFamiliaSelect" class="form-label small fw-semibold text-secondary mb-1">
                    <i class="fas fa-folder-open text-primary me-1"></i>Familia Profesional
                </label>
                <select id="filtroFamiliaSelect" class="form-select form-select-sm">
                    <option value="">Todas las familias profesionales</option>
                    @foreach($familias_profesionales as $familia)
                        <option value="{{ $familia->id }}">{{ $familia->codigo }} - {{ $familia->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex justify-content-md-end gap-2 mt-2 mt-md-0">
                <button type="button" id="toggleAllFamiliasBtn" class="btn btn-outline-primary btn-sm px-3">
                    <i class="fas fa-expand-alt me-1"></i>Expandir todo
                </button>
                <button type="button" id="limpiarFiltroCursosBtn" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="fas fa-broom me-1"></i>Limpiar
                </button>
            </div>
        </div>
    </div>

    <!-- Listado de Familias Profesionales con Cursos y Módulos -->
    <div class="accordion" id="familiasAccordion">
        @foreach($familias_profesionales as $index => $familia)
        <div class="card family-card-modern mb-3" data-familia-id="{{ $familia->id }}">
            <div class="card-header family-header-modern p-0" id="familiaHeading{{ $familia->id }}">
                <h2 class="mb-0">
                    <button class="btn btn-link btn-block text-left d-flex justify-content-between align-items-center p-3 w-100 collapsed" 
                            type="button" 
                            data-bs-toggle="collapse" 
                            data-bs-target="#familiaCollapse{{ $familia->id }}" 
                            aria-expanded="false" 
                            aria-controls="familiaCollapse{{ $familia->id }}">
                        <span class="d-flex align-items-center">
                            <i class="fas fa-folder-open text-primary me-2"></i>
                            <span>
                                <strong class="family-code-modern">{{ $familia->codigo }}</strong> - {{ $familia->nombre }}
                            </span>
                        </span>
                        <span class="d-flex align-items-center">
                            <span class="badge bg-primary rounded-pill me-2 family-course-count">{{ $familia->cursos->count() }} cursos</span>
                            <i class="fas fa-chevron-down accordion-icon-modern"></i>
                        </span>
                    </button>
                </h2>
            </div>

            <div id="familiaCollapse{{ $familia->id }}" class="collapse accordion-collapse" 
                 aria-labelledby="familiaHeading{{ $familia->id }}" 
                 data-bs-parent="#familiasAccordion">
                <div class="card-body p-3">
                    <div class="row g-2">
                        @foreach($familia->cursos as $curso)
                        <div class="col-12 col-lg-6 course-item-col" data-course-search="{{ strtolower($curso->codigo . ' ' . $curso->nombre) }}">
                            <div class="card course-card-modern h-100 mb-0 course-expanded">
                                <div class="card-body py-2 px-3 d-flex align-items-center">
                                    <div class="row align-items-center w-100 g-2 m-0">
                                        <div class="col-12 col-sm-8 p-0 pe-sm-2">
                                            <h5 class="mb-1">
                                                <span class="course-code-modern">{{ $curso->codigo }}</span> - {{ $curso->nombre }}
                                            </h5>
                                            <p class="text-muted mb-0 small">
                                                <i class="far fa-clock me-1"></i> {{ $curso->horas }} horas
                                                @if(isset($curso->modulos) && $curso->modulos->count() > 0)
                                                <span class="ms-2">
                                                    <i class="fas fa-layer-group me-1"></i> {{ $curso->modulos->count() }} módulos
                                                </span>
                                                @endif
                                            </p>
                                        </div>
                                        <div class="col-12 col-sm-4 text-sm-end p-0 mt-2 mt-sm-0">
                                            <form action="{{ Auth::user()?->rol == 'academia' 
                                                ? route('academia.asignar_curso', $curso->id) 
                                                : route('profesor.asignar_curso', $curso->id) }}" 
                                            method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm btn-modern-action text-nowrap">
                                                <i class="fas fa-plus-circle me-1"></i> Asignar
                                            </button>
                                            </form>
                                        </div>
                                    </div>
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

    <!-- Botón Volver -->
    <div class="text-center mt-4 pt-3 border-top">
        @if(Auth::user()?->rol === 'academia')
            <a href="{{ route('academia.miscursos') }}" class="btn btn-secondary btn-modern-back">
                <i class="fas fa-arrow-left me-2"></i> Volver a Mis Cursos
            </a>
        @elseif(Auth::user()?->rol === 'profesor')
            <a href="{{ route('profesor.miscursos') }}" class="btn btn-secondary btn-modern-back">
                <i class="fas fa-arrow-left me-2"></i> Volver a Mis Cursos
            </a>
        @else
            <a href="{{ url()->previous() }}" class="btn btn-secondary btn-modern-back">
                <i class="fas fa-arrow-left me-2"></i> Volver
            </a>
        @endif
    </div>
</div>

<style>
    .page-header-modern {
        background: linear-gradient(135deg, #4361ee, #3a0ca3) !important;
    }

    .filter-panel {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    
    .family-card-modern {
        border: none;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        overflow: hidden;
    }
    
    .family-card-modern:hover {
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.12);
    }
    
    .family-header-modern {
        background-color: white;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        cursor: pointer;
        border-radius: 10px 10px 0 0 !important;
    }
    
    .family-header-modern .btn-link {
        text-decoration: none;
        color: #333;
        font-weight: 600;
        transition: all 0.3s ease;
        background: none;
        border: none;
        width: 100%;
        text-align: left;
    }
    
    .family-header-modern .btn-link:hover {
        color: #4361ee;
    }
    
    .family-header-modern .btn-link:not(.collapsed) {
        color: #4361ee;
        background-color: rgba(67, 97, 238, 0.05);
        box-shadow: none;
        border-radius: 10px 10px 0 0 !important;
    }
    
    .family-header-modern .btn-link:focus {
        box-shadow: none;
        outline: none;
    }
    
    .family-code-modern {
        color: #4361ee;
    }
    
    .accordion-icon-modern {
        transition: transform 0.3s ease;
        font-size: 0.8rem;
    }
    
    .family-header-modern .btn-link:not(.collapsed) .accordion-icon-modern {
        transform: rotate(180deg);
    }
    
    /* Estilos para cursos en estado normal */
    .course-card-modern {
        border: none;
        border-radius: 8px;
        box-shadow: 0 1px 5px rgba(0, 0, 0, 0.05);
        transition: all 0.2s ease;
        border-left: 3px solid #4361ee;
        background-color: white;
    }
    
    .course-card-modern:hover {
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }
    
    /* Estilos específicos para cursos cuando están expandidos */
    .accordion-collapse.show .course-card-modern {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #3a56d4;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
        padding: 0.25rem 0.5rem;
    }
    
    .accordion-collapse.show .course-card-modern:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.09);
    }
    
    /* Ajustar tamaño de los elementos dentro de cursos expandidos */
    .accordion-collapse.show .course-card-modern h5 {
        font-size: 0.92rem;
        line-height: 1.3;
        margin-bottom: 0.25rem;
    }
    
    .accordion-collapse.show .course-card-modern .text-muted {
        font-size: 0.85rem;
    }
    
    .accordion-collapse.show .course-card-modern .course-code-modern {
        font-size: 0.9rem;
        color: #3a56d4;
    }
    
    /* Ajustar botón dentro de cursos expandidos */
    .accordion-collapse.show .btn-modern-action {
        padding: 0.4rem 0.8rem;
        font-size: 0.85rem;
    }
    
    .course-code-modern {
        color: #4361ee;
        font-weight: 600;
    }
    
    .btn-modern-action {
        background-color: #4361ee;
        border: none;
        border-radius: 6px;
        padding: 0.5rem 1rem;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .btn-modern-action:hover {
        background-color: #3a56d4;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(67, 97, 238, 0.3);
    }
    
    .btn-modern-back {
        border-radius: 6px;
        padding: 0.6rem 1.5rem;
        font-weight: 500;
    }
    
    /* Asegurar que el acordeón funcione correctamente */
    .accordion > .card {
        overflow: visible;
    }
    
    .accordion > .card > .card-header {
        margin-bottom: 0;
        border-radius: 0.375rem !important;
    }
    
    .collapse {
        visibility: visible !important;
    }
    
    /* Estilos para cuando se abre una familia */
    .accordion-collapse.show {
        background-color: #f8fafc;
        border-top: 1px solid rgba(0, 0, 0, 0.05);
        border-radius: 0 0 10px 10px;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    
    /* Animación para el acordeón */
    .accordion-collapse {
        transition: all 0.3s ease;
    }
    
    @media (max-width: 768px) {
        .course-card-modern .card-body .row {
            flex-direction: column;
            text-align: center;
        }
        
        .course-card-modern .card-body .col-md-4 {
            margin-top: 1rem;
        }
        
        .family-header-modern .btn-link {
            padding: 1rem 0.75rem;
        }
        
        .accordion-collapse.show .course-card-modern {
            margin: 0.3rem 0.3rem;
            transform: scale(0.97);
        }
    }
</style>

@push('scripts')
    <script src="{{ asset('public/js/academia-cursos.js?v=' . time()) }}"></script>
@endpush
@endsection