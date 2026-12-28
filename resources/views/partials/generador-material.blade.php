{{-- Solo para el administrador: pide a los agentes el material de un certificado --}}
<form id="rf-generador" class="mt-3" data-cursos="{{ route('admin.familias.cursos', ['familia' => '__ID__']) }}" data-enviar="{{ route('admin.solicitudes-material.store') }}">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="submit" name="tipo" value="material" class="btn btn-primary btn-sm" disabled>
            <i class="fas fa-book me-1" aria-hidden="true"></i>Generar material didáctico
        </button>
        <button type="submit" name="tipo" value="presentacion" class="btn btn-secondary btn-sm" disabled>
            <i class="fas fa-file-powerpoint me-1" aria-hidden="true"></i>Generar presentación
        </button>
    </div>
    <label for="rf-gen-familia" class="form-label small mb-1">Familia profesional</label>
    <select id="rf-gen-familia" class="form-select form-select-sm pe-5 text-truncate">
        <option value="">Selecciona una familia</option>
        @foreach($familias as $familia)
            <option value="{{ $familia->id }}">{{ $familia->nombre }}</option>
        @endforeach
    </select>
    <div id="rf-gen-certificados" class="mt-2" hidden>
        <label for="rf-gen-curso" class="form-label small mb-1">Certificado de Profesionalidad</label>
        <select id="rf-gen-curso" class="form-select form-select-sm pe-5 text-truncate"></select>
    </div>
    <p id="rf-gen-aviso" class="small mt-2 mb-0" role="status"></p>
    <ul id="rf-gen-lista" class="list-unstyled small mt-3 mb-0" aria-label="Últimas solicitudes"></ul>
</form>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('rf-generador');
    const familia = document.getElementById('rf-gen-familia');
    const caja = document.getElementById('rf-gen-certificados');
    const curso = document.getElementById('rf-gen-curso');
    const aviso = document.getElementById('rf-gen-aviso');
    const botones = form.querySelectorAll('button');
    const activar = () => botones.forEach(b => b.disabled = !curso.value);
    const avisar = (texto, error = false) => {
        aviso.textContent = texto;
        aviso.classList.toggle('text-danger', error);
    };

    const lista = document.getElementById('rf-gen-lista');
    const colores = { pendiente: 'neutral', en_curso: 'warning', terminada: 'success', error: 'warning' };
    const actualizar = async () => {
        try {
            const r = await fetch(form.dataset.enviar, { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            lista.replaceChildren(...(await r.json()).map(s => {
                const li = document.createElement('li');
                li.className = 'border-top py-2';
                const fila = document.createElement('div');
                fila.className = 'd-flex align-items-center justify-content-between gap-2';
                const que = document.createElement('span');
                que.className = 'fw-semibold';
                que.textContent = `${s.codigo} · ${s.tipo}`;
                const estado = document.createElement('span');
                estado.className = `rf-status-badge rf-status-${colores[s.estado] ?? 'neutral'}`;
                estado.textContent = s.rotulo;
                fila.append(que, estado);
                li.append(fila);
                if (s.detalle) {
                    const detalle = document.createElement('div');
                    detalle.className = 'text-muted text-break';
                    detalle.textContent = s.detalle;
                    li.append(detalle);
                }
                if (s.descarga) {
                    const enlace = document.createElement('a');
                    enlace.href = s.descarga;
                    enlace.textContent = 'Descargar';
                    li.append(enlace);
                }
                return li;
            }));
        } catch { /* se vuelve a intentar en la próxima */ }
    };
    actualizar();
    setInterval(() => document.hidden || actualizar(), 30000);

    familia.addEventListener('change', async () => {
        const id = familia.value;
        caja.hidden = true;
        curso.replaceChildren();
        activar();
        avisar(id ? 'Cargando certificados…' : '');
        if (!id) return;
        try {
            const r = await fetch(form.dataset.cursos.replace('__ID__', id), { headers: { Accept: 'application/json' } });
            if (!r.ok) throw new Error();
            const cursos = await r.json();
            if (familia.value !== id) return; // ya se ha elegido otra familia
            cursos.sort((a, b) => a.codigo.localeCompare(b.codigo));
            curso.replaceChildren(new Option('Selecciona un certificado', ''), ...cursos.map(c => new Option(`${c.codigo} · ${c.nombre}`, c.id)));
            caja.hidden = false;
            avisar('');
        } catch {
            if (familia.value === id) avisar('No se han podido cargar los certificados. Vuelve a elegir la familia.', true);
        }
    });

    curso.addEventListener('change', () => { activar(); avisar(''); });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (!curso.value || !e.submitter) return;
        botones.forEach(b => b.disabled = true);
        avisar('Enviando…');
        try {
            const r = await fetch(form.dataset.enviar, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ curso_id: curso.value, tipo: e.submitter.value }),
            });
            if (!r.ok) throw new Error();
            avisar((await r.json()).mensaje);
            actualizar();
        } catch {
            avisar('No se ha podido guardar la solicitud. Recarga la página y prueba otra vez.', true);
        }
        activar();
    });
})();
</script>
@endpush
