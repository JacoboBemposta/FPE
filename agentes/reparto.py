"""Reparto previo del Editor: cada concepto se explica en un solo apartado y cada ejemplo ocurre en un sitio distinto.

Los temarios oficiales se solapan (ergonomía, confidencialidad, calidad...). Como cada redactor
desaparece al entregar su tema, no sabe qué han escrito los demás: este reparto se lo dice.
"""
import re

import modelo

VACIAS = set('para como este esta esto entre sobre desde hasta cada todo toda todos todas debe deben puede pueden cuando donde según '
             'tanto también además mismo misma otros otras unos unas estos estas trabajo datos grabación'.split())


PERSONAS = ('Nuria', 'Óscar', 'Fátima', 'Iker', 'Rosa', 'Andrei', 'Lucía', 'Tomás', 'Yolanda', 'Samir', 'Elena', 'Gonzalo', 'Mei', 'Xavier', 'Pilar',
            'Bruno', 'Aitana', 'Rubén', 'Carmen', 'Diego', 'Irene', 'Marcos', 'Sara', 'Julián', 'Noelia', 'Hugo', 'Amparo', 'Víctor', 'Leire', 'Jorge')


def variados(lugares):
    """Quita las variantes de un mismo sitio: «empresas de gestión de X», «empresas de gestión de Y»..."""
    vistos, salida = set(), []
    for x in lugares:
        clave = tuple(x.split()[:3])
        if clave not in vistos:
            vistos.add(clave)
            salida.append(x)
    return salida


def palabras(t):
    return {p[:7] for p in re.findall(r'\w+', t.lower()) if len(p) > 3 and p not in VACIAS}


def parecido(a, b):
    """0 a 1: parte de las palabras de la frase más corta que está en la otra."""
    a, b = palabras(a), palabras(b)
    return len(a & b) / min(len(a), len(b)) if min(len(a), len(b)) >= 2 else 0.0


def claves(temas):
    return [(f'{n}.{k}', s) for n, t in enumerate(temas, 1) for k, s in enumerate(t['subtemas'], 1)]


def _criterios(capacidades, temas, n):
    """Criterios de evaluación oficiales del tema n. Si no hay una capacidad por tema, se dan todos."""
    propias = [capacidades[n - 1]] if len(capacidades) == len(temas) else capacidades
    return '\n'.join(f"- {x}" for c in propias for ce in c['criterios'] for x in ([ce['texto']] if not ce['detalle'] else [d.lstrip('–- ') for d in ce['detalle']]))


def repartir(contexto, temas, capacidades=()):
    """{'conceptos': {'1.1': [...]}, 'lugares': [...]}"""
    lista = '\n'.join(f"{c} [{temas[int(c.split('.')[0]) - 1]['titulo']}] {s['titulo'] or 'todo el tema'}"
                      + (f" (puntos: {'; '.join(s['puntos'])})" if s['puntos'] else '') for c, s in claves(temas))
    conceptos = {}
    for n, t in enumerate(temas, 1):
        propias = [c for c, _ in claves(temas) if c.startswith(f'{n}.')]
        dados = '\n'.join(f'{c}: {x}' for c, v in conceptos.items() for x in v) or 'ninguno todavía'
        esquema = {'type': 'object', 'required': propias, 'properties': {
            c: {'type': 'array', 'minItems': 3, 'maxItems': 8, 'items': {'type': 'string'}} for c in propias}}
        r = modelo.conversar_json([{'role': 'user', 'content': f"""{contexto}
Eres el editor del manual. Los apartados del temario se solapan y hay que evitar que dos redactores expliquen lo mismo.

TEMARIO COMPLETO:
{lista}

CRITERIOS DE EVALUACIÓN OFICIALES{' DE ESTE TEMA' if len(capacidades) == len(temas) else ' (usa los que correspondan a este tema)'}:
{_criterios(capacidades, temas, n) or 'no constan'}

CONCEPTOS YA ASIGNADOS A OTROS APARTADOS (no los repitas):
{dados}

Asigna a cada apartado del tema {n} de 3 a 8 conceptos concretos que se explicarán solo ahí, en 4 a 12 palabras cada uno.
- Cada concepto va al apartado cuyo título lo nombra de forma más directa. Si otro apartado posterior lo nombra mejor, déjaselo a él.
- Todo lo que piden los criterios de evaluación de este tema tiene que quedar en algún apartado, nombrado con claridad (por ejemplo, signos, herramientas, normas o consecuencias que citen).
- Busca lo específico del apartado, lo que lo distingue de los demás, no generalidades como «importancia de la precisión».
- No salgas del temario ni inventes normas."""}], esquema, maximo=2000, temperatura=0.2)
        for c in propias:
            previos = [x for v in conceptos.values() for x in v]
            conceptos[c] = [x.strip().rstrip('.') for x in r[c] if not any(parecido(x, y) > 0.75 for y in previos)]
    return {'conceptos': conceptos, 'lugares': _lugares(contexto)}


def _lugares(contexto):
    esquema = {'type': 'object', 'required': ['lugares'], 'properties': {'lugares': {'type': 'array', 'minItems': 40, 'maxItems': 40, 'items': {'type': 'string'}}}}
    r = modelo.conversar_json([{'role': 'user', 'content': f'{contexto}\nEnumera 40 empresas, servicios o entidades de España, todos de sectores distintos, '
                                'donde podría trabajar una persona con este certificado. De 2 a 5 palabras cada uno, sin nombres propios, en minúscula.'}],
                              esquema, maximo=1200, temperatura=0.6)
    salida = []
    for x in r['lugares']:
        x = x.strip().rstrip('.').lower()
        if x and not any(palabras(x) and palabras(x) == palabras(y) for y in salida):
            salida.append(x)
    return salida
