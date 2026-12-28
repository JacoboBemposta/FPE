"""¿Está en el tema todo lo que pide el BOE?

La tabla de contenidos se busca en las explicaciones; los criterios de evaluación, en las explicaciones y los ejercicios.

El modelo dice dónde se trata cada cosa y copia una frase que lo demuestre. El programa comprueba que esa
frase existe de verdad en el texto: si no aparece, cuenta como no cubierta.

Lo que se exige se fija antes de redactar, en una lista cerrada de puntos sacada solo de las palabras del BOE:
así el revisor no puede ir pidiendo cosas nuevas en cada vuelta.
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


def texto(tema, n, ejercicios=True, solo=None):
    """Todo lo que lee el alumnado, con el número de cada apartado. Sin las soluciones. Con `solo`, esos apartados (desde 1)."""
    partes = []
    for k, s in enumerate(tema['subtemas'], 1):
        if solo and k not in solo:
            continue
        partes.append(f"[{n + 1}.{k}] {s['titulo']}\n" + _bloques(s['textos']['entrada']))
        partes += [f'{p}\n{_bloques(b)}' for p, b in zip(s['puntos'], s['textos']['puntos'])]
        partes.append(_bloques(s['ejemplo']))
        if not ejercicios:
            continue
        partes += [f"ACTIVIDAD PROPUESTA: {e['titulo']}. {e['situacion']}" if e['tipo'] == 'propuesta' else f"EJERCICIO: {e['titulo']}. {e['situacion']} Tareas: {' '.join(e['tareas'])}{' Datos: ' + ' '.join(e['datos']) if e['tipo'] == 'cronometro' else ''}" for e in s['ejercicios']]
        partes += [f'PREGUNTA: {p}' for p in s['preguntas']]
    return '\n\n'.join(partes)


def _llano(t):
    return re.sub(r'\W+', ' ', t.lower()).strip()


def _esta(cita, todo):
    """La cita está en el texto, aunque el modelo la haya recortado con puntos suspensivos."""
    trozos = [_llano(x) for x in re.split(r'\.\.\.|…', cita)]
    trozos = [x for x in trozos if len(x.split()) >= 4]
    def casi(x):  # el modelo se salta a veces una palabra al copiar: vale si coinciden tres de cada cuatro grupos de palabras
        p = x.split()
        grupos = [' '.join(p[i:i + 4]) for i in range(len(p) - 3)]
        return x in todo or len(grupos) >= 8 and sum(g in todo for g in grupos) >= 0.75 * len(grupos)
    return bool(trozos) and all(casi(x) for x in trozos)


def exigencias(contexto, lista):
    """{código: [punto obligatorio, ...]} con lo que nombra el texto oficial y nada más. El programa comprueba cada punto con sus palabras."""
    salida = {}
    for i in range(0, len(lista), 6):
        grupo = lista[i:i + 6]
        punto = {'type': 'object', 'required': ['palabras', 'punto'], 'properties': {'palabras': {'type': 'string'}, 'punto': {'type': 'string'}}}
        try:
            r = modelo.conversar_json([{'role': 'user', 'content': f"""{contexto}
Estos son textos del programa oficial. De cada uno, haz la lista de lo que un manual tiene que tratar para cumplirlo.

""" + '\n'.join(f'{c}: {t}' for c, t in grupo) + """

- De 1 a 5 puntos por texto: uno por cada cosa que el texto nombra. Si solo nombra una, un punto.
- "palabras": las palabras del texto oficial de las que sale el punto, copiadas letra por letra.
- "punto": qué hay que tratar, en 4 a 15 palabras.
- No añadas nada que el texto no nombre: ni leyes, ni programas, ni cantidades, ni ejemplos tuyos. Lo que va tras «u otros» no se exige."""}],
                {'type': 'object', 'required': [c for c, _ in grupo], 'properties': {c: {'type': 'array', 'minItems': 1, 'maxItems': 5, 'items': punto} for c, _ in grupo}},
                maximo=3000, temperatura=0, modelo=modelo.REVISOR, piensa=modelo.PIENSA)
        except modelo.SinRespuesta:
            r = {}
        for c, t in grupo:
            plano = _llano(t)
            buenos = [x['punto'].strip().rstrip('.') for x in r.get(c, []) if _llano(x['palabras']) and _llano(x['palabras']) in plano]
            salida[c] = list(dict.fromkeys(buenos)) or [t]  # sin lista válida, se exige el texto oficial tal cual
    return salida


def comprobar(contexto, tema, n, lista, que='criterios', solo=None):
    """[{codigo, criterio, estado, apartado, cita, que_falta}] en el orden de `lista`.

    Los puntos de cada uno salen de tema['exigencias']. Si el tema no cabe de una vez, se mira por mitades.
    """
    try:
        return _comprobar(contexto, tema, n, lista, que, solo)
    except modelo.NoCabe:
        partes = solo or list(range(1, len(tema['subtemas']) + 1))
        if len(partes) < 2:
            raise
        print(f'      el tema {n + 1} es demasiado largo para comprobarlo de una vez: se mira por partes', flush=True)
        m = len(partes) // 2
        a, b = (comprobar(contexto, tema, n, lista, que, p) for p in (partes[:m], partes[m:]))
        salida = []
        for x, y in zip(a, b):  # de cada punto vale el mejor resultado de las dos mitades
            puntos = [p if p['esta'] else q for p, q in zip(x['puntos'], y['puntos'])]
            salida.append(_resumir(x['codigo'], x['criterio'], puntos))
        return salida


def _resumir(codigo, criterio, puntos):
    """El estado sale de contar los puntos: el revisor no lo elige."""
    si, no = [p for p in puntos if p['esta']], [p for p in puntos if not p['esta']]
    return {'codigo': codigo, 'criterio': criterio, 'estado': 'cubierto' if not no else 'parcial' if si else 'falta', 'apartado': (no or si)[0]['apartado'],
            'cita': si[0]['cita'] if si else '', 'que_falta': '; '.join(f"{p['punto']} ({p['que_falta']})" if p['que_falta'] else p['punto'] for p in no), 'puntos': puntos}


def _comprobar(contexto, tema, n, lista, que, solo):
    claves = [f'{n + 1}.{k}' for k in solo or range(1, len(tema['subtemas']) + 1)]
    todo = texto(tema, n, que == 'criterios', solo)
    plano, exigido = _llano(todo), tema.get('exigencias', {})
    if que == 'criterios':
        rotulo, encargo = 'CRITERIOS DE EVALUACIÓN OFICIALES', 'si un manual permite aprender y practicar lo que se evaluará'
        vale = 'el texto lo explica o un ejercicio o una actividad propuesta lo hace practicar'
    else:
        rotulo, encargo = 'EPÍGRAFES DE LA TABLA DE CONTENIDOS OFICIAL', 'si un manual desarrolla los epígrafes oficiales'
        vale = 'el texto lo explica, aunque sea con otras palabras'
    filas = [(c, t, i, p) for c, t in lista for i, p in enumerate(exigido.get(c) or [t], 1)]
    campo = {'type': 'object', 'required': ['cita', 'que_falta', 'esta', 'apartado'], 'properties': {
        'cita': {'type': 'string'}, 'que_falta': {'type': 'string'}, 'esta': {'type': 'boolean'}, 'apartado': {'type': 'string', 'enum': claves}}}
    vistos = {}
    for i in range(0, len(filas), 8):  # de ocho en ocho, para que mire cada uno con atención
        grupo = filas[i:i + 8]
        ids = [f'{c}-{k}' for c, _, k, _ in grupo]
        oficiales = dict.fromkeys((c, t) for c, t, _, _ in grupo)
        r = modelo.conversar_json([{'role': 'user', 'content': f"""{contexto}
Compruebas {encargo}. Que se nombre algo de pasada no es enseñarlo.

TEXTO DEL TEMA:
<<<
{todo}
>>>

{rotulo}:
""" + '\n'.join(f'{c}: {t}' for c, t in oficiales) + """

PUNTOS QUE TIENES QUE COMPROBAR, y solo estos:
""" + '\n'.join(f'{x}: {p}' for x, (_, _, _, p) in zip(ids, grupo)) + f"""

De cada punto:
- "cita": la frase del texto que mejor demuestra que se trata, copiada letra por letra. Vacía si no hay ninguna.
- "que_falta": vacío si se trata; si no, en una frase, qué parte de ese punto no aparece. No pidas nada que el punto no nombre, ni más cantidad de ejemplos o de práctica.
- "esta": verdadero si {vale}; falso si no aparece o solo se nombra.
- "apartado": dónde se trata o, si falta, el apartado donde encajaría mejor."""}],
            {'type': 'object', 'required': ids, 'properties': dict.fromkeys(ids, campo)}, contexto=32768, maximo=3000, temperatura=0,
            modelo=modelo.REVISOR, piensa=modelo.PIENSA)
        for x, (c, _, k, p) in zip(ids, grupo):
            y = {'punto': p, **r[x]}
            if y['esta'] and not _esta(y['cita'], plano):
                y = {**y, 'esta': False, 'que_falta': 'no se ha encontrado la frase que lo demuestra', 'cita_falsa': y['cita']}
            vistos[c, k] = y
    return [_resumir(c, t, [vistos[c, k] for k in range(1, len(exigido.get(c) or [t]) + 1)]) for c, t in lista]
