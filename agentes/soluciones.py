"""Revisión de los ejercicios: el revisor los resuelve sin ver la solución del manual y después compara.

Los de buscar errores no pasan por aquí: sus fallos y su solución los pone el programa.
"""
import re

import correccion
import fuentes
import modelo
import textos as textos_md

TXT = {'type': 'string'}
COMPARAR = {'type': 'object', 'required': ['errores'], 'properties': {'errores': {'type': 'array', 'maxItems': 5, 'items': {
    'type': 'object', 'required': ['donde', 'cita', 'motivo', 'sustituir_por'], 'properties': {
        'donde': {'type': 'string', 'enum': ['solucion', 'enunciado']}, 'cita': TXT, 'motivo': TXT, 'sustituir_por': TXT}}}}}


def _numeradas(l):
    return '\n'.join(f'{i}. {x}' for i, x in enumerate(l, 1))


def _enunciado(e):
    return f"{e['titulo']}\n{e['situacion']}\nDATOS\n" + '\n'.join(f'- {x}' for x in e['datos']) + f"\nTAREAS\n{_numeradas(e['tareas'])}"


def _explicado(s):
    return '\n'.join('\n'.join([b['texto'], *(f'- {x}' for x in b['elementos'])]) for t in (s['textos']['entrada'], *s['textos']['puntos']) for b in t)


def _pedir(nombre, esquema, maximo, **datos):
    return correccion._preguntar(textos_md.instruccion(nombre, **datos), esquema, maximo, modelo.REVISOR)


def revisar_ejercicio(contexto, seccion, explicado, e, fuente):
    """Corrige en su sitio lo que se confirma. Devuelve (cambios, dudas)."""
    comun = {'contexto': contexto, 'seccion': seccion, 'explicado': explicado, 'enunciado': _enunciado(e), 'referencia': correccion._referencia(fuente)}
    n = len(e['tareas'])
    esquema = {'type': 'object', 'required': ['respuestas'], 'properties': {'respuestas': {'type': 'array', 'minItems': n, 'maxItems': n, 'items': TXT}}}
    otra = _pedir('revisor-resolver', esquema, 2500, **comun)['respuestas']
    errores = _pedir('revisor-comparar', COMPARAR, 2000, **comun, solucion=_numeradas(e['solucion']), otra=_numeradas(otra))['errores']
    cambios, dudas = [], []
    for x in errores:
        antes, despues = (re.sub(r'^\d+\. ', '', x[q].strip()) for q in ('cita', 'sustituir_por'))
        campos = [(e['solucion'], i) for i in range(len(e['solucion']))] if x['donde'] == 'solucion' and e['solucion'] else [(e, 'situacion'), *((e[q], i) for q in ('datos', 'tareas') for i in range(len(e[q])))]
        sitios = [(c, k) for c, k in campos if antes and antes in c[k]]
        ficha = {'seccion': seccion, 'ejercicio': e['titulo'], 'donde': x['donde'], 'antes': antes, 'despues': despues, 'motivo': x['motivo'], 'propone': modelo.REVISOR}
        if antes == despues and antes:
            continue
        if not sitios:  # no se puede señalar la frase: el aviso va en la primera línea de ese ejercicio
            dudas.append({**ficha, 'antes': campos[0][0][campos[0][1]], 'despues': despues or 'sin propuesta', 'motivo': f"{x['motivo']} Se refiere a: «{antes}»."})
            continue
        c, k = sitios[0]
        # El enunciado no se toca nunca: cambiar un dato puede estropear las demás tareas.
        if x['donde'] == 'solucion' and despues and len(sitios) == 1 and c[k].count(antes) == 1 and len(despues) <= 1.6 * len(antes) + 60:
            parrafo = f"{comun['enunciado']}\nSOLUCIÓN\n{_numeradas(e['solucion'])}"
            vale, razon = correccion.confirmar(contexto, f'Solución de un ejercicio de {seccion}', parrafo, antes, despues, fuente, modelo.REVISOR)
            if vale:
                c[k] = c[k].replace(antes, despues)
                cambios.append(ficha)
                continue
            ficha['descarte'] = razon
        dudas.append(ficha)
    return cambios, dudas


def revisar(contexto, tema, titulo_tema):
    cambios, dudas, fallos = [], [], []
    for s in tema['subtemas']:
        titulo = s['titulo'] or titulo_tema
        fuente = fuentes.para(titulo, titulo_tema)[1]
        for e in s['ejercicios']:
            if e['tipo'] != 'caso':
                continue
            try:
                c, d = revisar_ejercicio(contexto, titulo, _explicado(s), e, fuente)
            except modelo.FALLO as fallo:
                modelo.anotar(fallo, titulo)
                fallos.append(e['titulo'])
                continue
            cambios += c
            dudas += d
    return cambios, dudas, fallos
