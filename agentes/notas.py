"""Notas de quien ha leído el manual: el Editor comprueba cada una y corrige solo si hay un error de verdad.

Archivo JSON: [{"apartado": "5.3", "cita": "texto copiado del manual", "nota": "qué está mal"}]
"""
import json
import pathlib

import correccion
import fuentes
import modelo
import textos as textos_md

ESQUEMA = {'type': 'object', 'required': ['comprobacion', 'hay_error', 'sustituir_por'], 'properties': {
    'comprobacion': {'type': 'string'}, 'hay_error': {'type': 'boolean'}, 'sustituir_por': {'type': 'string'}}}


def leer(ruta):
    lista = json.loads(pathlib.Path(ruta).read_text(encoding='utf-8'))
    for x in lista:
        if not all(isinstance(x.get(q), str) and x[q].strip() for q in ('apartado', 'cita', 'nota')):
            raise ValueError(f'Cada nota necesita apartado, cita y nota: {x}')
    return lista


def _sitios(o):
    """(contenedor, clave) de cada texto que cuelga de `o`."""
    for k in (range(len(o)) if isinstance(o, list) else list(o)):
        if isinstance(o[k], str):
            yield o, k
        elif isinstance(o[k], (list, dict)):
            yield from _sitios(o[k])


def _piezas(s):
    """(rótulo, pieza, ejercicio) de un apartado. Un ejercicio es una sola pieza: el dato y su solución cambian a la vez."""
    yield '', s['textos'], None
    yield 'Ejemplo de ', s['ejemplo'], None
    for e in s['ejercicios']:
        yield 'Ejercicio de ', e, e
    yield 'Preguntas de ', s['preguntas'], None


def _parrafo(pieza, ejercicio, c, k):
    if not ejercicio:
        return c[k]
    e = ejercicio
    return '\n'.join([e['titulo'], e['situacion'], 'DATOS', *e['datos'], 'TAREAS', *e['tareas'], 'SOLUCIÓN', *e['solucion'], *(x['bien'] for x in e.get('errores', []))])


def aplicar(contexto, tema, titulo_tema, n, lista):
    """Devuelve cuántas notas ha corregido. Las que no, quedan como comentario para el docente."""
    rev, hechas = tema['revision'], 0
    for x in lista:
        s = tema['subtemas'][int(x['apartado'].split('.')[1]) - 1]
        titulo, cita = s['titulo'] or titulo_tema, x['cita']
        halladas = [(r, p, e, [(c, k) for c, k in _sitios(p) if cita in c[k]]) for r, p, e in _piezas(s)]
        halladas = [h for h in halladas if h[3]]
        if len(halladas) != 1:
            print(f"      nota sin aplicar en {x['apartado']}: la cita aparece en {len(halladas)} sitios: «{cita[:70]}»", flush=True)
            continue
        rotulo, pieza, e, sitios = halladas[0]
        seccion, fuente, parrafo = rotulo + titulo, fuentes.para(titulo, titulo_tema)[1], _parrafo(pieza, e, *sitios[0])
        ficha = {'seccion': seccion, 'antes': cita, 'despues': 'sin propuesta', 'motivo': x['nota'], 'propone': 'nota'}
        if e:
            en_solucion = any(c is e['solucion'] for c, _ in sitios)
            ficha.update(ejercicio=e['titulo'], donde='solucion' if en_solucion else 'enunciado')
        razon = 'sin respuesta clara'
        try:
            r = correccion._preguntar(textos_md.instruccion('revisor-nota', contexto=contexto, seccion=seccion, referencia=correccion._referencia(fuente),
                                                            parrafo=parrafo, cita=cita, nota=x['nota']), ESQUEMA, 2500, modelo.REVISOR)
            nuevo, razon = r['sustituir_por'].strip(), r['comprobacion']
            if r['hay_error'] and nuevo and nuevo != cita:
                ficha['despues'] = nuevo
                vale, razon = correccion.aprobar(contexto, seccion, parrafo, cita, nuevo, x['nota'], fuente, modelo.REVISOR)
                if vale:
                    for c, k in sitios:
                        c[k] = c[k].replace(cita, nuevo)
                    hechas += 1
                    destino = rev['soluciones']['cambios'] if e and ficha['donde'] == 'solucion' else rev['cambios']
                    destino.append(ficha)
                    for lista_dudas in (rev['dudas'], rev['soluciones']['dudas']):  # el aviso anterior sobre esa misma frase ya está resuelto
                        lista_dudas[:] = [d for d in lista_dudas if d['antes'] not in cita]
                    print(f"      nota aplicada en {x['apartado']}: «{cita[:90]}» → «{nuevo[:160]}»", flush=True)
                    continue
        except modelo.SinRespuesta:
            pass
        (rev['soluciones']['dudas'] if e else rev['dudas']).append({**ficha, 'descarte': razon})
        print(f"      nota en comentario, {x['apartado']}: «{cita[:90]}»: {razon[:200]}", flush=True)
    return hechas
