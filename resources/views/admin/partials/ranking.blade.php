{{-- Lista con barras: $titulo, $filas [['nombre','total','texto'?,'enlace'?]], $vacio --}}
@php $mayor = max(1, collect($filas)->max('total') ?? 0); @endphp
<div class="rf-panel st-panel">
    <h3 class="st-titulo">{{ $titulo }}</h3>
    @forelse($filas as $fila)
        <div class="st-fila">
            <div class="d-flex justify-content-between gap-3">
                <span class="text-truncate" title="{{ $fila['nombre'] }}">
                    @isset($fila['enlace'])<a href="{{ $fila['enlace'] }}">{{ $fila['nombre'] }}</a>@else{{ $fila['nombre'] }}@endisset
                </span>
                <span class="fw-semibold rf-tabular text-nowrap">{{ $fila['texto'] ?? number_format($fila['total'], 0, ',', '.') }}</span>
            </div>
            <div class="st-barra" aria-hidden="true"><span style="width: {{ round($fila['total'] / $mayor * 100, 1) }}%"></span></div>
        </div>
    @empty
        <p class="small text-muted mb-0">{{ $vacio ?? 'Todavía no hay datos.' }}</p>
    @endforelse
</div>
