<!-- Modal Fallos al generar material -->
<div class="modal fade" id="fallosModal" tabindex="-1" aria-labelledby="fallosTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="fallosTitulo">Fallos al generar material</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @forelse($fallos as $s)
                    <div class="{{ $loop->last ? '' : 'border-bottom pb-3 mb-3' }}">
                        <div class="d-flex align-items-start justify-content-between gap-3">
                            <div>
                                <div class="fw-semibold text-dark">{{ $s->curso->codigo }}{{ $s->parte ? " · {$s->parte}" : '' }} · {{ \App\Models\SolicitudMaterial::TIPOS[$s->tipo] ?? $s->tipo }}</div>
                                <div class="small text-muted">{{ $s->terminada_en?->format('d/m/Y H:i') }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.solicitudes-material.relanzar', $s) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-rotate-right me-1" aria-hidden="true"></i>Relanzar</button>
                            </form>
                        </div>
                        <p class="small mb-1 mt-2"><strong>Motivo:</strong> {{ $s->detalle ?: 'Sin detalle.' }}</p>
                        <p class="small mb-0"><strong>Qué hacer:</strong> {{ $s->consejo() }}</p>
                    </div>
                @empty
                    <p class="mb-0">No hay ningún fallo pendiente. Si se para alguna solicitud, aparecerá aquí y recibirás un correo.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Modal Comunicado a los usuarios -->
<div class="modal fade" id="comunicadoModal" tabindex="-1" aria-labelledby="comunicadoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form class="modal-content" id="comunicadoForm" action="{{ route('admin.comunicado') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="comunicadoTitulo">Escribir a los usuarios</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @foreach($errors->comunicado->all() as $error)
                    <p class="text-danger small mb-2">{{ $error }}</p>
                @endforeach
                <div class="mb-3">
                    <label class="form-label" for="comunicadoAsunto">Asunto</label>
                    <input type="text" name="asunto" id="comunicadoAsunto" class="form-control" maxlength="120" value="{{ old('asunto') }}" placeholder="Ej.: Felices fiestas y novedades en RedFPE" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="comunicadoTexto">Texto</label>
                    <textarea name="texto" id="comunicadoTexto" class="form-control" rows="10" maxlength="10000" required>{{ old('texto') }}</textarea>
                    <div class="form-text">El saludo «Hola, nombre:» y el enlace de baja se añaden solos. Separa los párrafos con una línea en blanco.</div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="verificados" value="1" id="comunicadoVerificados" data-n="{{ $verificados }}" @checked(old('verificados'))>
                    <label class="form-check-label small" for="comunicadoVerificados">Enviar solo a quienes han verificado su correo ({{ $verificados }} de {{ $destinatarios }})</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="accion" value="prueba" class="btn btn-secondary">Enviarme una prueba</button>
                <button type="submit" name="accion" value="todos" class="btn btn-primary" id="comunicadoTodos" data-n="{{ $destinatarios }}">Enviar a {{ $destinatarios }} usuarios</button>
            </div>
        </form>
    </div>
</div>
<script>
addEventListener('load', () => {
    const casilla = document.getElementById('comunicadoVerificados'), todos = document.getElementById('comunicadoTodos');
    const cuantos = () => casilla.checked ? casilla.dataset.n : todos.dataset.n;
    const rotular = () => todos.textContent = `Enviar a ${cuantos()} usuarios`;
    casilla.addEventListener('change', rotular);
    rotular();
    document.getElementById('comunicadoForm').addEventListener('submit', e => {
        if (e.submitter === todos && !confirm(`Se enviará un correo a ${cuantos()} usuarios. No se puede deshacer. ¿Continuar?`)) e.preventDefault();
    });
    const abrir = @json(old('texto') !== null || $errors->comunicado->any()) ? 'comunicadoModal' : (location.hash === '#fallos' ? 'fallosModal' : null);
    if (abrir) bootstrap.Modal.getOrCreateInstance(document.getElementById(abrir)).show();
});
</script>
