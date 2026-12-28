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
        } catch {
            avisar('No se ha podido guardar la solicitud. Recarga la página y prueba otra vez.', true);
        }
        activar();
    });
})();
</script>
@endpush
