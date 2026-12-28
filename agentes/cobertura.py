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


def _trozos(t):
    """Separa por comas, puntos y puntos y coma, sin tocar lo que va entre paréntesis."""
    trozos = [x.strip(' .') for x in re.split(r'[,;](?![^(]*\))|\.(?=\s|$)(?![^(]*\))', t)]
    return [x for x in trozos if x and not re.fullmatch(r'etc|(?:entre )?otr[oa]s', x, re.I)]


def nombrados(epigrafe):
    """Lo que nombra un epígrafe oficial, con sus mismas palabras: «Cabos: firme, seno y gaza» -> firme, seno, gaza.

    Lo separa el programa y no el modelo: así no se queda nada fuera ni se exige nada que el BOE no diga.
    Si no es una enumeración, vale el epígrafe entero.
    """
    t = re.sub(r' \(dentro de «.*»\)$', '', epigrafe).strip(' .')
    lista = _trozos(t.split(':', 1)[1] if ':' in t else t)
    if len(lista) > 1 or ':' in t:
        if m := re.match(r'(.+?) (?:y|e) (.+)$', lista[-1] if lista else ''):  # el último «y» cierra la enumeración
            lista[-1:] = [m[1], m[2]]
    corta = len(lista) > 1 and all(len(x.split()) <= 5 for x in lista)
    return list(dict.fromkeys(lista)) if corta else [t]


def exigencias(contexto, lista):
    """{código: [punto obligatorio, ...]} con palabras del texto oficial y nada más.

    Los epígrafes los separa el programa. Los criterios, que son frases, el modelo; pero solo puede copiar trozos.
    """
    salida = {c: nombrados(t) for c, t in lista if c[0].isdigit()}
    lista = [(c, t) for c, t in lista if c not in salida]
    trozo = {'type': 'string'}
    for i in range(0, len(lista), 6):
        grupo = lista[i:i + 6]
        try:
            r = modelo.conversar_json([{'role': 'user', 'content': f"""{contexto}
Estos son criterios de evaluación oficiales. Separa cada uno en las cosas distintas que nombra.

""" + '\n'.join(f'{c}: {t}' for c, t in grupo) + """

- De 1 a 4 trozos por criterio, copiados letra por letra del texto. Si solo pide una cosa, un trozo.
- Cada trozo tiene que entenderse solo. No repitas la misma idea en dos trozos.
- No añadas nada: ni palabras tuyas, ni ejemplos."""}],
                {'type': 'object', 'required': [c for c, _ in grupo], 'properties': {c: {'type': 'array', 'minItems': 1, 'maxItems': 4, 'items': trozo} for c, _ in grupo}},
                maximo=3000, temperatura=0, modelo=modelo.REVISOR, piensa=modelo.PIENSA)
        except modelo.SinRespuesta:
            r = {}
        for c, t in grupo:
            plano = _llano(t)
            buenos = [x.strip().rstrip('.') for x in r.get(c, []) if len(_llano(x).split()) >= 2 and _llano(x) in plano]
            salida[c] = list(dict.fromkeys(buenos)) or [t]  # sin lista válida, se exige el texto oficial tal cual
    return salida


SEGUNDA = {'type': 'object', 'required': ['cita', 'razon', 'falta'], 'properties': {'cita': {'type': 'string'}, 'razon': {'type': 'string'}, 'falta': {'type': 'boolean'}}}


def _segunda_lectura(contexto, todo, plano, oficial, y):
    """Antes de decir que falta algo, otra lectura mira solo ese punto. Si demuestra con una frase que está, no falta."""
    try:
        r = modelo.conversar_json([{'role': 'user', 'content': f"""{contexto}
Un revisor dice que a este tema le falta una parte del programa oficial. Comprueba si es verdad.

TEXTO DEL TEMA:
<<<
{todo}
>>>

TEXTO OFICIAL: {oficial}
PARTE QUE FALTARÍA: {y['punto']}
MOTIVO DEL REVISOR: {y['que_falta'] or 'no la encuentra'}

- "cita": la frase del tema que mejor trata esa parte, copiada letra por letra. Vacía si no hay ninguna.
- "razon": en una frase, si el tema dice algo de esa parte o no.
- "falta": falso si el tema dice qué es, para qué sirve, dónde está o cómo se hace, aunque sea breve o con otras palabras. También es falso si el motivo pide algo que el TEXTO OFICIAL no nombra, como clases, más detalle o más ejemplos.
  Verdadero solo si esa parte no aparece o únicamente se menciona su nombre."""}], SEGUNDA, contexto=32768, maximo=1500, temperatura=0, modelo=modelo.REVISOR, piensa=modelo.PIENSA)
    except modelo.SinRespuesta:
        return y
    if not r['falta'] and _esta(r['cita'], plano):
        return {**y, 'esta': True, 'cita': r['cita'], 'que_falta': '', 'segunda_lectura': r['razon']}
    return {**y, 'que_falta': r['razon'] if r['falta'] else y['que_falta']}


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
            salida.append(resumir(x['codigo'], x['criterio'], puntos))
        return salida


def resumir(codigo, criterio, puntos):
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
    vistos, oficial = {}, dict(lista)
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
            vistos[c, k] = y if y['esta'] else _segunda_lectura(contexto, todo, plano, oficial[c], y)
    return [resumir(c, t, [vistos[c, k] for k in range(1, len(exigido.get(c) or [t]) + 1)]) for c, t in lista]
