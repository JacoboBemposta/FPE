{{-- Arriba, el material ya generado, que se envía por correo. Abajo, se pide a los agentes el de un certificado. El certificado completo y las presentaciones, solo el administrador --}}
@php($admin = Auth::user()->rol === 'admin')
<section id="rf-hecho" class="mt-3 pt-3 border-top" aria-labelledby="rf-hecho-titulo">
    <h3 id="rf-hecho-titulo" class="h6 fw-semibold mb-2"><i class="fas fa-folder-open me-2" aria-hidden="true"></i>Material ya generado</h3>
    <p id="rf-hecho-vacio" class="small text-muted mb-0" role="status">Cargando…</p>
    <div id="rf-hecho-campos" hidden>
        <label for="rf-hecho-familia" class="form-label small mb-1">Familia profesional</label>
        <select id="rf-hecho-familia" class="form-select form-select-sm pe-5 text-truncate"></select>
        <div id="rf-hecho-certificados" class="mt-2" hidden>
            <label for="rf-hecho-curso" class="form-label small mb-1">Certificado de Profesionalidad</label>
            <select id="rf-hecho-curso" class="form-select form-select-sm pe-5 text-truncate"></select>
        </div>
        <div id="rf-hecho-partes" class="mt-2" hidden>
            <label for="rf-hecho-parte" class="form-label small mb-1">Qué quieres recibir</label>
            <select id="rf-hecho-parte" class="form-select form-select-sm pe-5 text-truncate"></select>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <button type="button" id="rf-hecho-enviar" class="btn btn-primary btn-sm" disabled>
                <i class="fas fa-envelope me-1" aria-hidden="true"></i>Enviar por correo
            </button>
            <span id="rf-hecho-estado" class="rf-status-badge" hidden></span>
        </div>
        <p id="rf-hecho-aviso" class="small mt-2 mb-0" role="status"></p>
    </div>
</section>
<form id="rf-generador" class="mt-4 pt-3 border-top" aria-labelledby="rf-gen-titulo" data-cursos="{{ route('material.cursos', ['familia' => '__ID__']) }}" data-partes="{{ route('material.partes', ['curso' => '__ID__']) }}" data-enviar="{{ route('material.store') }}">
    <h3 id="rf-gen-titulo" class="h6 fw-semibold mb-2"><i class="fas fa-wand-magic-sparkles me-2" aria-hidden="true"></i>Generar material nuevo con IA</h3>
    <p id="rf-gen-cola" class="small text-muted mb-3" role="status"></p>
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
    <div id="rf-gen-partes" class="mt-2" hidden>
        <label for="rf-gen-parte" class="form-label small mb-1">Qué quieres generar</label>
        <select id="rf-gen-parte" class="form-select form-select-sm pe-5 text-truncate"></select>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <button type="submit" name="tipo" value="material" class="btn btn-primary btn-sm" disabled>
            <i class="fas fa-book me-1" aria-hidden="true"></i>Generar material didáctico
        </button>
        @if($admin)
        <button type="submit" name="tipo" value="presentacion" class="btn btn-secondary btn-sm" disabled>
            <i class="fas fa-file-powerpoint me-1" aria-hidden="true"></i>Generar presentación
        </button>
        @endif
    </div>
    <p id="rf-gen-aviso" class="small mt-2 mb-0" role="status"></p>
    <ul id="rf-gen-lista" class="list-unstyled small mt-3 mb-0" aria-label="Solicitudes sin terminar o sin revisar"></ul>
</form>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('rf-generador');
    const familia = document.getElementById('rf-gen-familia');
    const caja = document.getElementById('rf-gen-certificados');
    const curso = document.getElementById('rf-gen-curso');
    const cajaPartes = document.getElementById('rf-gen-partes');
    const parte = document.getElementById('rf-gen-parte');
    const aviso = document.getElementById('rf-gen-aviso');
    const botones = form.querySelectorAll('button');
    const cola = document.getElementById('rf-gen-cola');
    const activar = () => botones.forEach(b => b.disabled = !curso.value || !parte.value);
    const avisar = (texto, error = false) => {
        aviso.textContent = texto;
        aviso.classList.toggle('text-danger', error);
    };

    const lista = document.getElementById('rf-gen-lista');
    const colores = { pendiente: 'neutral', en_curso: 'warning', error: 'warning', sin_revisar: 'warning', a_medias: 'warning', revisado: 'success', terminada: 'success' };
    const renglon = (texto, estado, rotulo, clase) => {
        const fila = document.createElement('div');
        fila.className = 'd-flex align-items-center justify-content-between gap-2';
        const que = document.createElement('span');
        que.className = clase;
        que.textContent = texto;
        fila.append(que);
        if (rotulo) {
            const marca = document.createElement('span');
            marca.className = `rf-status-badge flex-shrink-0 rf-status-${colores[estado] ?? 'neutral'}`;
            marca.textContent = rotulo;
            fila.append(marca);
        }
        return fila;
    };
    const abiertos = new Set(); // los desplegados siguen así cuando se actualiza la lista
    const partesDe = (modulos, clave) => {
        const ul = document.createElement('ul');
        ul.className = 'list-unstyled mt-2 mb-0 ps-2 border-start';
        const punto = (b, clase) => {
            const li = document.createElement('li');
            li.className = clase;
            li.append(renglon(`${b.codigo} · ${b.nombre}`, b.estado, b.rotulo, 'text-break'));
            return li;
        };
        ul.append(...modulos.flatMap(m => [punto(m, 'py-1'), ...m.unidades.map(u => punto(u, 'py-1 ps-3'))]));

        const bloques = modulos.flatMap(m => m.unidades.length ? m.unidades : [m]);
        const cuantos = estado => bloques.filter(b => b.estado === estado).length;
        const terminados = cuantos('sin_revisar') + cuantos('revisado');
        const caja = document.createElement('details');
        caja.className = 'mt-1';
        caja.open = abiertos.has(clave);
        caja.addEventListener('toggle', () => caja.open ? abiertos.add(clave) : abiertos.delete(clave));
        const resumen = document.createElement('summary');
        resumen.className = 'text-muted';
        resumen.textContent = `Módulos y unidades: ${terminados} de ${bloques.length} terminados` + (cuantos('sin_revisar') ? `, ${cuantos('sin_revisar')} sin revisar` : '');
        caja.append(resumen, ul);
        return caja;
    };
    // Material ya generado: se elige y se envía por correo, sin generarlo otra vez
    const hechoVacio = document.getElementById('rf-hecho-vacio');
    const hechoCampos = document.getElementById('rf-hecho-campos');
    const familias = @json($familias->pluck('nombre', 'id'));
    const hechoFamilia = document.getElementById('rf-hecho-familia');
    const hechoCertificados = document.getElementById('rf-hecho-certificados');
    const hechoCurso = document.getElementById('rf-hecho-curso');
    const hechoPartes = document.getElementById('rf-hecho-partes');
    const hechoParte = document.getElementById('rf-hecho-parte');
    const hechoEnviar = document.getElementById('rf-hecho-enviar');
    const hechoAviso = document.getElementById('rf-hecho-aviso');
    const hechoEstado = document.getElementById('rf-hecho-estado');
    let generados = null;
    const partesHechas = () => generados?.find(c => String(c.id) === hechoCurso.value)?.partes ?? [];
    const valorDe = p => p.codigo ?? 'todo';
    const mostrarHecho = () => {
        const p = partesHechas().find(x => valorDe(x) === hechoParte.value);
        hechoEnviar.disabled = !p;
        hechoEstado.hidden = !p;
        hechoEstado.textContent = p ? (p.revisado ? 'Revisado' : 'Sin revisar: no lo uses aún en clase') : '';
        hechoEstado.className = `rf-status-badge rf-status-${p?.revisado ? 'success' : 'warning'}`;
    };
    const ponerPartes = (elegida = '') => {
        const partes = partesHechas();
        const nombre = p => ({ certificado: '', modulo: `Módulo ${p.codigo} · `, unidad: `\u00a0\u00a0\u00a0\u00a0Unidad ${p.codigo} · ` })[p.tipo] + p.nombre + (p.revisado ? '' : ' (sin revisar)');
        const opciones = [new Option('Selecciona qué quieres recibir', '')];
        @if($admin)
        const faltan = generados.find(c => String(c.id) === hechoCurso.value)?.faltan ?? 0;
        if (faltan) {
            const incompleto = new Option(`Certificado completo (${faltan === 1 ? 'falta 1 unidad' : `faltan ${faltan} unidades`} por generar)`, 'falta');
            incompleto.disabled = true;
            opciones.push(incompleto);
        }
        @endif
        hechoParte.replaceChildren(...opciones, ...partes.map(p => new Option(nombre(p), valorDe(p))));
        hechoParte.value = partes.some(p => valorDe(p) === elegida) ? elegida : '';
        hechoPartes.hidden = !partes.length;
        mostrarHecho();
    };
    const ponerCursos = (elegido = '', p = '') => {
        const cursos = generados.filter(c => String(c.familia) === hechoFamilia.value);
        hechoCurso.replaceChildren(new Option('Selecciona un certificado', ''), ...cursos.map(c => new Option(`${c.codigo} · ${c.nombre}`, c.id)));
        hechoCurso.value = cursos.some(c => String(c.id) === elegido) ? elegido : '';
        hechoCertificados.hidden = !cursos.length;
        ponerPartes(p);
    };
    const ponerGenerados = nuevos => {
        if (JSON.stringify(nuevos) === JSON.stringify(generados)) return; // sin cambios: no se toca lo que se esté eligiendo
        const [f, c, p] = [hechoFamilia.value, hechoCurso.value, hechoParte.value];
        generados = nuevos;
        const suyas = [...new Set(nuevos.map(x => String(x.familia)))].sort((a, b) => (familias[a] ?? '').localeCompare(familias[b] ?? ''));
        hechoFamilia.replaceChildren(new Option('Selecciona una familia', ''), ...suyas.map(x => new Option(familias[x] ?? 'Otra familia', x)));
        hechoFamilia.value = suyas.includes(f) ? f : '';
        ponerCursos(c, p);
        hechoCampos.hidden = !nuevos.length;
        hechoVacio.hidden = !!nuevos.length;
        hechoVacio.textContent = 'Todavía no hay material disponible.';
    };
    const avisarHecho = (texto, error = false) => {
        hechoAviso.textContent = texto;
        hechoAviso.classList.toggle('text-danger', error);
    };
    const enviarHecho = async cuerpo => {
        try {
            const r = await fetch(form.dataset.enviar, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ ...cuerpo, tipo: 'material', hecho: true }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok && !datos.mensaje) throw new Error();
            avisarHecho(datos.mensaje, !r.ok);
        } catch {
            avisarHecho('No se ha podido enviar. Recarga la página y prueba otra vez.', true);
        }
    };
    hechoFamilia.addEventListener('change', () => { avisarHecho(''); ponerCursos(); });
    hechoCurso.addEventListener('change', () => { avisarHecho(''); ponerPartes(); });
    hechoParte.addEventListener('change', () => { avisarHecho(''); mostrarHecho(); });
    hechoEnviar.addEventListener('click', async () => {
        const p = hechoParte.value;
        if (!p) return;
        hechoEnviar.disabled = true;
        avisarHecho('Enviando…');
        await enviarHecho({ curso_id: hechoCurso.value, parte: p === 'todo' ? null : p });
        mostrarHecho();
    });
    const actualizar = async () => {
        try {
            const r = await fetch(form.dataset.enviar, { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const datos = await r.json();
            ponerGenerados(datos.generados);
            cola.textContent = datos.cola.texto;
            cola.classList.toggle('text-danger', datos.cola.llena);
            cola.classList.toggle('text-muted', !datos.cola.llena);
            lista.replaceChildren(...datos.solicitudes.map(s => {
                const li = document.createElement('li');
                li.className = 'border-top py-2';
                const cabecera = renglon(`${s.codigo} · ${s.parte ?? 'Completo'} · ${s.tipo}`, s.estado, s.rotulo, 'fw-semibold');
                cabecera.classList.add('flex-wrap');
                cabecera.lastElementChild.classList.remove('flex-shrink-0'); // en el móvil, la hora de fin pasa a otra línea en vez de cortarse
                li.append(cabecera);
                if (s.detalle) {
                    const detalle = document.createElement('div');
                    detalle.className = 'text-muted text-break';
                    detalle.textContent = s.detalle;
                    li.append(detalle);
                }
                if (s.partes.length) li.append(partesDe(s.partes, `${s.codigo} ${s.parte ?? ''}`));
                return li;
            }));
        } catch { /* se vuelve a intentar en la próxima */ }
        if (!generados) hechoVacio.textContent = 'No se ha podido cargar. Se volverá a intentar en unos segundos.';
    };
    actualizar();
    setInterval(() => document.hidden || actualizar(), 30000);

    familia.addEventListener('change', async () => {
        const id = familia.value;
        caja.hidden = true;
        cajaPartes.hidden = true;
        curso.replaceChildren();
        parte.replaceChildren();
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

    curso.addEventListener('change', async () => {
        const id = curso.value;
        cajaPartes.hidden = true;
        parte.replaceChildren();
        activar();
        avisar(id ? 'Cargando módulos…' : '');
        if (!id) return;
        try {
            const r = await fetch(form.dataset.partes.replace('__ID__', id), { headers: { Accept: 'application/json' } });
            if (!r.ok) throw new Error();
            const modulos = await r.json();
            if (curso.value !== id) return; // ya se ha elegido otro certificado
            const opcion = (b, tipo, sangria = '') => new Option(`${sangria}${tipo} ${b.codigo} · ${b.nombre}${b.horas ? ` (${b.horas} h)` : ''}`, b.codigo);
            parte.replaceChildren(
                new Option('Selecciona qué generar', ''),
                @if($admin)
                new Option('Certificado completo (lo que más tarda)', 'todo'),
                @endif
                ...modulos.flatMap(m => [opcion(m, 'Módulo'), ...m.unidades.map(u => opcion(u, 'Unidad', '\u00a0\u00a0\u00a0\u00a0'))]),
            );
            cajaPartes.hidden = false;
            avisar('');
        } catch {
            if (curso.value === id) avisar('No se han podido cargar los módulos. Vuelve a elegir el certificado.', true);
        }
    });

    parte.addEventListener('change', () => { activar(); avisar(''); });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (!curso.value || !parte.value || !e.submitter) return;
        botones.forEach(b => b.disabled = true);
        avisar('Enviando…');
        try {
            const r = await fetch(form.dataset.enviar, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ curso_id: curso.value, parte: parte.value === 'todo' ? null : parte.value, tipo: e.submitter.value }),
            });
            const datos = await r.json().catch(() => ({}));
            if (!r.ok && !datos.mensaje) throw new Error();
            avisar(datos.mensaje, !r.ok);
            actualizar();
        } catch {
            avisar('No se ha podido guardar la solicitud. Recarga la página y prueba otra vez.', true);
        }
        activar();
    });
})();
</script>
@endpush
