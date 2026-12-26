"""¿Está en el tema todo lo que pide el BOE?

La tabla de contenidos se busca en las explicaciones; los criterios de evaluación, en las explicaciones y los ejercicios.

El modelo dice dónde se trata cada cosa y copia una frase que lo demuestre. El programa comprueba que esa
frase existe de verdad en el texto: si no aparece, cuenta como no cubierta.
"""
import re

import modelo

ESTADOS = ['cubierto', 'parcial', 'falta']


def criterios(bloque, temas, n):
    """[(código, texto)] del tema n (desde 0). Si no hay una capacidad por tema, se devuelven todos los del bloque."""
    caps = bloque['capacidades']
    propias = [caps[n]] if len(caps) == len(temas) else caps
    salida = []
    for c in propias:
        for ce in c['criterios']:
            if ce['detalle']:
                salida += [(f"{ce['codigo']}.{i}", re.sub(r'^\W+', '', d)) for i, d in enumerate(ce['detalle'], 1)]
            else:
                salida.append((ce['codigo'], ce['texto']))
    return salida


def contenidos(tema, n):
    """[(número, título)] de cada apartado y punto de la tabla de contenidos oficial del tema n (desde 0)."""
    salida = []
    for k, s in enumerate(tema['subtemas'], 1):
        salida.append((f'{n + 1}.{k}', s['titulo'] or tema['titulo']))
        salida += [(f'{n + 1}.{k}.{i}', f"{p} (dentro de «{s['titulo']}»)") for i, p in enumerate(s['puntos'], 1)]
    return salida


def _bloques(bs):
    return '\n'.join('\n'.join([b['texto'], *(f'- {e}' for e in b['elementos'])]) for b in bs)


def texto(tema, n, ejercicios=True):
    """Todo lo que lee el alumnado, con el número de cada apartado. Sin las soluciones."""
    partes = []
    for k, s in enumerate(tema['subtemas'], 1):
        partes.append(f"[{n + 1}.{k}] {s['titulo']}\n" + _bloques(s['textos']['entrada']))
        partes += [f'{p}\n{_bloques(b)}' for p, b in zip(s['puntos'], s['textos']['puntos'])]
        partes.append(_bloques(s['ejemplo']))
        if not ejercicios:
            continue
        partes += [f"EJERCICIO: {e['titulo']}. {e['situacion']} Tareas: {' '.join(e['tareas'])}" for e in s['ejercicios']]
        partes += [f'PREGUNTA: {p}' for p in s['preguntas']]
    return '\n\n'.join(partes)


def _llano(t):
    return re.sub(r'\W+', ' ', t.lower()).strip()


def _esta(cita, todo):
    """La cita está en el texto, aunque el modelo la haya recortado con puntos suspensivos."""
    trozos = [_llano(x) for x in re.split(r'\.\.\.|…', cita)]
    trozos = [x for x in trozos if len(x.split()) >= 4]
    return bool(trozos) and all(x in todo for x in trozos)


def comprobar(contexto, tema, n, lista, que='criterios'):
    """[{codigo, criterio, estado, apartado, cita, que_falta}] en el orden de `lista`."""
    claves = [f'{n + 1}.{k}' for k in range(1, len(tema['subtemas']) + 1)]
    todo, salida = texto(tema, n, que == 'criterios'), []
    plano = _llano(todo)
    if que == 'criterios':
        rotulo, encargo = 'CRITERIOS DE EVALUACIÓN OFICIALES', 'si un manual permite aprender y practicar lo que se evaluará'
    else:
        rotulo, encargo = 'EPÍGRAFES DE LA TABLA DE CONTENIDOS OFICIAL', 'si un manual desarrolla todos los epígrafes oficiales, con cada cosa que nombra su título'
    for i in range(0, len(lista), 5):  # de cinco en cinco, para que mire cada uno con atención
        grupo = lista[i:i + 5]
        campos = {c: {'type': 'object', 'required': ['cita', 'que_falta', 'estado', 'apartado'], 'properties': {
            'cita': {'type': 'string'}, 'que_falta': {'type': 'string'}, 'estado': {'type': 'string', 'enum': ESTADOS},
            'apartado': {'type': 'string', 'enum': claves}}} for c, _ in grupo}
        r = modelo.conversar_json([{'role': 'user', 'content': f"""{contexto}
Compruebas {encargo}. Sé estricto: que se nombre algo de pasada no es enseñarlo.

TEXTO DEL TEMA:
<<<
{todo}
>>>

{rotulo}:
""" + '\n'.join(f'{c}: {t}' for c, t in grupo) + """

De cada uno:
- "cita": la frase del texto que mejor demuestra que se enseña, copiada letra por letra. Vacía si no hay ninguna.
- "que_falta": en una frase, qué se pide que el texto no trata. Vacío si no falta nada.
- "estado": "cubierto" si con el texto se puede aprender lo que pide; "parcial" si falta una parte importante; "falta" si no se trata.
- "apartado": dónde se trata o, si falta, el apartado donde encajaría mejor."""}],
            {'type': 'object', 'required': [c for c, _ in grupo], 'properties': campos}, contexto=32768, maximo=2500, temperatura=0,
            modelo=modelo.REVISOR, piensa=modelo.PIENSA)
        for c, t in grupo:
            x = r[c]
            if x['estado'] != 'falta' and not _esta(x['cita'], plano):
                x = {**x, 'estado': 'falta', 'que_falta': x['que_falta'] or t, 'cita_falsa': x['cita']}
            salida.append({'codigo': c, 'criterio': t, **x})
    return salida
