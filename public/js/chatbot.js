(function () {
    var root = document.getElementById('rfChat');
    if (!root) return;

    var panel = document.getElementById('rfChatPanel');
    var toggle = document.getElementById('rfChatToggle');
    var form = document.getElementById('rfChatForm');
    var input = document.getElementById('rfChatInput');
    var log = document.getElementById('rfChatLog');
    var token = document.querySelector('meta[name="csrf-token"]').content;
    var button = form.querySelector('button');

    function open(state) {
        panel.hidden = !state;
        toggle.setAttribute('aria-expanded', String(state));
        if (state) input.focus();
    }

    function cell(tag, value) {
        var c = document.createElement(tag);
        c.textContent = value;
        return c;
    }

    function table(data) {
        var t = document.createElement('table');
        t.className = 'table table-sm table-striped table-bordered bg-white mb-2';
        t.style.whiteSpace = 'normal';
        if (data.titulo) t.createCaption().textContent = data.titulo;
        t.style.captionSide = 'top';
        var head = t.createTHead().insertRow();
        data.columnas.forEach(function (name) {
            var th = cell('th', name);
            th.scope = 'col';
            head.appendChild(th);
        });
        var body = t.createTBody();
        data.filas.forEach(function (row) {
            var tr = body.insertRow();
            row.forEach(function (value) { tr.appendChild(cell('td', value)); });
        });
        return t;
    }

    // Siempre textContent: nada de lo mostrado se interpreta como HTML.
    function add(text, mine, link, tables) {
        var p = document.createElement('div');
        p.className = 'p-2 mb-3 rounded ' + (mine ? 'bg-primary text-white ms-4' : 'bg-light' + (tables && tables.length ? '' : ' me-4'));
        p.style.whiteSpace = 'pre-line';
        p.textContent = text;
        (tables || []).forEach(function (data) { p.appendChild(table(data)); });
        if (link) {
            var a = document.createElement('a');
            a.href = link;
            a.className = 'd-block mt-1';
            a.textContent = 'Ver más';
            p.appendChild(a);
        }
        log.appendChild(p);
        // Las respuestas largas se empiezan a leer por el principio.
        log.scrollTop = mine ? log.scrollHeight : p.offsetTop - log.offsetTop;
        return p;
    }

    toggle.addEventListener('click', function () { open(panel.hidden); });
    document.getElementById('rfChatClose').addEventListener('click', function () { open(false); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var question = input.value.trim();
        if (!question || button.disabled) return;

        add(question, true);
        input.value = '';
        button.disabled = true;
        var waiting = add('Escribiendo…', false);

        fetch(root.dataset.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ pregunta: question })
        })
            .then(function (r) {
                if (r.status === 429) return { respuesta: 'Has hecho muchas preguntas seguidas. Espera un minuto.' };
                if (r.status === 419) return { respuesta: 'La página ha caducado. Recárgala para seguir.' };
                if (!r.ok) throw new Error();
                return r.json();
            })
            .then(function (data) {
                waiting.remove();
                add(data.respuesta, false, data.enlace, data.tablas);
            })
            .catch(function () {
                waiting.remove();
                add('No he podido responder. Inténtalo más tarde.', false);
            })
            .finally(function () { button.disabled = false; });
    });
})();
