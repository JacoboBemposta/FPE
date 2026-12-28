"""Revisión final del Editor: corrige solo errores objetivos. Si todo está bien, no cambia nada.

Buscan los dos modelos y decide REVISOR. Lo que solo ve BUSCADOR no se cambia: queda como comentario.
Tres filtros con contextos limpios:
1. buscar: propone posibles errores.
2. juzgar: mira la frase original SIN ver la propuesta. Si no encuentra un error objetivo, se acabó.
3. aprobar: comprueba que la propuesta es cierta y arregla ese error.
"""
import difflib

import controles
import gramatica
import modelo
import textos as textos_md

TIPOS = ['ninguno', 'dato_falso', 'cuenta_o_paso_que_no_sale', 'contradiccion', 'sin_sentido', 'falta_de_ortografia']
BUSCAR = {'type': 'object', 'required': ['errores'], 'properties': {'errores': {'type': 'array', 'maxItems': 4, 'items': {
    'type': 'object', 'required': ['fragmento', 'cita', 'clase', 'motivo', 'sustituir_por'], 'properties': {
        'clase': {'type': 'string', 'enum': ['error', 'inventado', 'fuera_de_tema']},
        'fragmento': {'type': 'integer'}, 'cita': {'type': 'string'}, 'motivo': {'type': 'string'}, 'sustituir_por': {'type': 'string'}}}}}}
JUZGAR = {'type': 'object', 'required': ['comprobacion', 'tipo_de_error'], 'properties': {
    'comprobacion': {'type': 'string'}, 'tipo_de_error': {'type': 'string', 'enum': TIPOS}}}
APROBAR = {'type': 'object', 'required': ['comprobacion', 'es_cierta', 'arregla_el_error', 'conserva_lo_demas'], 'properties': {
    'comprobacion': {'type': 'string'}, 'es_cierta': {'type': 'boolean'}, 'arregla_el_error': {'type': 'boolean'}, 'conserva_lo_demas': {'type': 'boolean'}}}


def _de_bloques(bloques):
    for b in bloques:
        if b['texto']:
            yield b, 'texto'
        yield from ((b['elementos'], i) for i in range(len(b['elementos'])))


def huecos(tema):
    """(sección, [(contenedor, clave), ...], apartado) de cada texto que se puede corregir.

    Los ejercicios quedan fuera: sus datos llevan errores a propósito para que el alumnado los encuentre.
    """
    yield 'Introducción', list(_de_bloques(tema['introduccion']['bloques'])), ''
    for s in tema['subtemas']:
        yield s['titulo'], list(_de_bloques(s['textos']['entrada'])), s['titulo']
        for p, b in zip(s['puntos'], s['textos']['puntos']):
            yield p, list(_de_bloques(b)), s['titulo']
        yield f"Ejemplo de {s['titulo']}", list(_de_bloques(s['ejemplo'])), s['titulo']
        yield f"Actividad de {s['titulo']}", [(e, k) for e in s['ejercicios'] if e['tipo'] == 'propuesta' for k in ('situacion', 'prepara', 'adaptar')], s['titulo']


def huecos_casos(tema):
    """Los ejercicios que no llevan errores a propósito, para el corrector gramatical."""
    for s in tema['subtemas']:
        for e in s['ejercicios']:
            if e['tipo'] == 'caso':
                yield f"Ejercicio de {s['titulo']}", [(e, 'situacion'), *((e[q], i) for q in ('tareas', 'solucion') for i in range(len(e[q])))], s['titulo']


def huecos_preguntas(tema):
    for s in tema['subtemas']:
        yield f"Preguntas de {s['titulo']}", [(s['preguntas'], i) for i in range(len(s['preguntas']))], s['titulo']


def _referencia(fuente):
    return f'\nInformación comprobada (manda sobre lo que tú recuerdes):\n<<<\n{fuente}\n>>>\n' if fuente else ''


def _preguntar(pedido, esquema, maximo, quien):
    try:
        return modelo.conversar_json([{'role': 'user', 'content': pedido}], esquema, maximo=maximo, temperatura=0, modelo=quien, piensa=modelo.PIENSA and quien == modelo.REVISOR)
    except modelo.SinRespuesta:
        return modelo.conversar_json([{'role': 'user', 'content': pedido}], esquema, maximo=maximo, temperatura=0.5, modelo=quien, piensa=modelo.PIENSA and quien == modelo.REVISOR)


def buscar(contexto, seccion, textos, fuente, quien):
    pedido = textos_md.instruccion('revisor-buscar', contexto=contexto, seccion=seccion, referencia=_referencia(fuente)) + '\n' + '\n'.join(f'[{i}] {t}' for i, t in enumerate(textos, 1))
    return _preguntar(pedido, BUSCAR, 2500, quien)['errores']


def juzgar(contexto, seccion, parrafo, frase, fuente, quien=modelo.REVISOR):
    """Tipo de error de la frase, sin saber que alguien ha propuesto cambiarla."""
    pedido = textos_md.instruccion('revisor-juzgar', contexto=contexto, seccion=seccion, referencia=_referencia(fuente), parrafo=parrafo, frase=frase)
    r = _preguntar(pedido, JUZGAR, 450, quien)
    return r['tipo_de_error'], r['comprobacion']


def aprobar(contexto, seccion, parrafo, original, propuesta, error, fuente, quien):
    pedido = textos_md.instruccion('revisor-aprobar', contexto=contexto, seccion=seccion, referencia=_referencia(fuente), parrafo=parrafo, error=error, original=original, propuesta=propuesta)
    r = _preguntar(pedido, APROBAR, 450, quien)
    return r['es_cierta'] and r['arregla_el_error'] and r['conserva_lo_demas'], r['comprobacion']


def confirmar(contexto, seccion, parrafo, original, propuesta, fuente, quien):
    """(vale, motivo). Ante una respuesta cortada, no se cambia nada."""
    try:
        tipo, razon = juzgar(contexto, seccion, parrafo, original, fuente, quien)
        if tipo == 'ninguno':
            return False, f'no hay error objetivo: {razon}'
        vale, nota = aprobar(contexto, seccion, parrafo, original, propuesta, razon, fuente, quien)
        return (True, f'{tipo}: {razon}') if vale else (False, f'la propuesta no sirve: {nota}')
    except modelo.SinRespuesta:
        return False, 'sin respuesta clara: se deja como estaba'


def _proponer(contexto, seccion, sitios, fuente, quien):
    """(propuestas que se pueden juzgar, descartadas sin preguntar, avisos para el docente que no cambian el texto)."""
    buenas, descartes, avisos = [], [], []
    for e in buscar(contexto, seccion, [c[k] for c, k in sitios], fuente, quien):
        n = e['fragmento'] - 1
        antes, despues = e['cita'].strip(), e['sustituir_por'].strip()
        if not 0 <= n < len(sitios) or e['clase'] == 'error' and (not despues or despues == antes):
            continue
        c, k = sitios[n]
        if e['clase'] != 'error':  # se avisa al docente; quitarlo o no es decisión suya
            if antes and antes in c[k]:
                avisos.append({'seccion': seccion, 'antes': antes, 'despues': '', 'motivo': e['motivo'], 'propone': quien, 'clase': e['clase']})
            continue
        ficha = {'seccion': seccion, 'antes': antes, 'despues': despues, 'motivo': e['motivo'], 'propone': quien}
        if not antes or c[k].count(antes) != 1 or difflib.SequenceMatcher(None, antes, despues, autojunk=False).ratio() < 0.4 or len(despues) > 1.3 * len(antes) + 20:
            aviso = quien == modelo.REVISOR and antes and c[k].count(antes) == 1
            (avisos if aviso else descartes).append({**ficha, 'descarte': 'la cita no está en el texto o reescribe demasiado'})
            continue
        nuevo = c[k].replace(antes, despues)
        tramos = [(a, b) for op, a, b, _, _ in difflib.SequenceMatcher(None, c[k], nuevo, autojunk=False).get_opcodes() if op != 'equal']
        if any(controles.en_muestra(c[k], a, max(b, a + 1)) for a, b in tramos) or len(controles.pares_iguales(nuevo)) > len(controles.pares_iguales(c[k])):
            (avisos if quien == modelo.REVISOR else descartes).append({**ficha, 'descarte': 'toca una muestra puesta a propósito'})
            continue
        buenas.append((ficha, c, k, fuente))
    return buenas, descartes, avisos


def revisar(contexto, secciones):
    """`secciones`: [(sección, sitios, fuente)]. Corrige en su sitio. Devuelve (cambios, dudas, descartes, secciones sin revisar).

    Primero trabaja BUSCADOR con todo y después REVISOR, para no estar cargando un modelo y otro en cada sección.
    """
    propuestas, descartes, dudas, fallos = [], [], [], {}
    opinion = {}
    for quien in dict.fromkeys((modelo.BUSCADOR, modelo.REVISOR)):
        for seccion, sitios, fuente in secciones:
            try:
                b, d, a = _proponer(contexto, seccion, sitios, fuente, quien)
            except modelo.FALLO as e:
                modelo.anotar(e, seccion)
                fallos[seccion] = fallos.get(seccion, 0) + 1
                continue
            propuestas += [p for p in b if not any(p[0]['antes'] == q[0]['antes'] and p[0]['despues'] == q[0]['despues'] for q in propuestas)]
            descartes += d
            dudas += [x for x in a if x['antes'] not in {y['antes'] for y in dudas}]
        for i, (f, c, k, fuente) in enumerate(propuestas):
            opinion[i, quien] = confirmar(contexto, f['seccion'], c[k], f['antes'], f['despues'], fuente, quien)
    cambios = []
    for i, (f, c, k, _) in enumerate(propuestas):
        vale, razon = opinion[i, modelo.REVISOR]
        otro, su_razon = opinion.get((i, modelo.BUSCADOR), (False, ''))
        if vale and gramatica.disponible() and (raras := gramatica.palabras_raras(f['despues']) - gramatica.palabras_raras(f['antes'])):
            descartes.append({**f, 'descarte': f'la corrección mete palabras que no existen: {", ".join(sorted(raras))}'})
            continue
        if vale and c[k].count(f['antes']) == 1:
            c[k] = c[k].replace(f['antes'], f['despues'])
            cambios.append({**f, 'motivo': razon})
        elif otro:
            dudas.append({**f, 'motivo': su_razon, 'descarte': razon})
        elif f['propone'] == modelo.REVISOR:  # lo vio al buscar aunque luego lo diera por bueno: que decida el docente
            dudas.append({**f, 'descarte': razon})
        else:
            descartes.append({**f, 'descarte': razon})
    return cambios, dudas, descartes, [s for s, n in fallos.items() if n > 1 or modelo.BUSCADOR == modelo.REVISOR]
