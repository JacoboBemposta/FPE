@extends('layouts.app')

@section('title', 'Calificaciones — ' . ($cursoAcademico->curso->codigo ?? 'Curso'))

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="rf-code">{{ $cursoAcademico->curso->codigo ?? 'N/A' }}</span>
                <span class="rf-eyebrow">Acta de evaluación</span>
            </div>
            <h1 class="rf-page-title">Calificaciones del Curso</h1>
            <p class="rf-page-subtitle">{{ $cursoAcademico->curso->nombre }}</p>
        </div>

        <div class="rf-toolbar-actions">
            <a href="{{ route('academia.detalleCurso', $cursoAcademico->id) }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>Volver al curso
            </a>
        </div>
    </div>

    <!-- Matriz de Calificaciones -->
    <div class="rf-table-card">
        <div class="rf-table-meta">
            <span>Introduce notas entre <strong>0</strong> y <strong>10</strong> (admite decimales). El guardado es automático.</span>
            <span class="rf-status-badge rf-status-success">Autoguardado activo</span>
        </div>

        <div class="table-responsive">
            <table class="table rf-table table-bordered">
                <thead>
                    <tr>
                        <th style="min-width: 210px;">Módulos</th>
                        @foreach($cursoAcademico->curso->modulos as $modulo)
                            @if($modulo->unidades->count() > 0)
                                <th colspan="{{ $modulo->unidades->count() }}" class="text-center">
                                    <div class="form-check d-inline-flex align-items-center gap-1 m-0">
                                        <input class="form-check-input modulo-checkbox m-0"
                                               type="checkbox"
                                               name="modulos[]"
                                               value="{{ $modulo->id }}"
                                               id="modulo{{ $modulo->id }}">
                                        <label class="form-check-label" for="modulo{{ $modulo->id }}">
                                            <span class="rf-code">{{ $modulo->codigo }}</span>
                                        </label>
                                    </div>
                                </th>
                            @else
                                <th class="text-center">
                                    <div class="form-check d-inline-flex align-items-center gap-1 m-0">
                                        <input class="form-check-input modulo-checkbox m-0"
                                               type="checkbox"
                                               name="modulos[]"
                                               value="{{ $modulo->id }}"
                                               id="modulo{{ $modulo->id }}">
                                        <label class="form-check-label" for="modulo{{ $modulo->id }}">
                                            <span class="rf-code">{{ $modulo->codigo }}</span>
                                        </label>
                                    </div>
                                </th>
                            @endif
                        @endforeach
                    </tr>
                    <tr>
                        <th>Participante</th>
                        @foreach($cursoAcademico->curso->modulos as $modulo)
                            @if($modulo->unidades->count() > 0)
                                @foreach($modulo->unidades as $unidad)
                                    <th class="text-center rf-mono">{{ $unidad->codigo }}</th>
                                @endforeach
                            @else
                                <th class="text-center rf-mono">{{ $modulo->codigo }}</th>
                            @endif
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($cursoAcademico->alumnos as $alumno)
                        <tr>
                            <td>
                                <div class="form-check d-flex align-items-center gap-2 m-0">
                                    <input class="form-check-input alumno-checkbox m-0"
                                           type="checkbox"
                                           name="alumnos[]"
                                           value="{{ $alumno->id }}"
                                           id="alumno{{ $alumno->id }}">
                                    <label class="form-check-label fw-medium" for="alumno{{ $alumno->id }}" title="{{ $alumno->nombre }}">
                                        {{ Str::limit($alumno->nombre, 28) }}
                                    </label>
                                </div>
                            </td>
                            @foreach($cursoAcademico->curso->modulos as $modulo)
                                @if($modulo->unidades->count() > 0)
                                    @foreach($modulo->unidades as $unidad)
                                        @php
                                            $calificacion = $alumno->calificaciones
                                                ->where('unidad_formativa_id', $unidad->id)
                                                ->first();
                                        @endphp
                                        <td class="text-center">
                                            <input type="number"
                                                   name="calificaciones[{{ $alumno->id }}][unidad][{{ $unidad->id }}]"
                                                   class="form-control calificacion-input"
                                                   min="0" max="10" step="0.01"
                                                   placeholder="—"
                                                   value="{{ $calificacion ? $calificacion->nota : '' }}"
                                                   @if($calificacion) data-calificacion-id="{{ $calificacion->id }}" @endif
                                                   data-tipo="unidad"
                                                   data-curso-academico-id="{{ $cursoAcademico->id }}"
                                                   data-alumno-curso-id="{{ $alumno->id }}"
                                                   data-unidad-id="{{ $unidad->id }}">
                                        </td>
                                    @endforeach
                                @else
                                    @php
                                        $calificacionModulo = $alumno->calificaciones
                                            ->where('modulo_id', $modulo->id)
                                            ->whereNull('unidad_formativa_id')
                                            ->first();
                                    @endphp
                                    <td class="text-center">
                                        <input type="number"
                                               name="calificaciones[{{ $alumno->id }}][modulo][{{ $modulo->id }}]"
                                               class="form-control calificacion-input"
                                               min="0" max="10" step="0.01"
                                               placeholder="—"
                                               value="{{ $calificacionModulo ? $calificacionModulo->nota : '' }}"
                                               @if($calificacionModulo) data-calificacion-id="{{ $calificacionModulo->id }}" @endif
                                               data-tipo="modulo"
                                               data-curso-academico-id="{{ $cursoAcademico->id }}"
                                               data-alumno-curso-id="{{ $alumno->id }}"
                                               data-modulo-id="{{ $modulo->id }}">
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="50" class="text-center text-muted py-5">
                                No hay participantes registrados en este curso para calificar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
    <meta name="calificaciones-store-route" content="{{ route('academia.calificaciones.store', [], false) }}">
    <script src="{{ asset('public/js/academia-calificaciones.js?v=2') }}"></script>
@endpush
@endsection
