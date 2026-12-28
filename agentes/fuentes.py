"""Textos oficiales que se entregan al redactor cuando el apartado trata de una materia regulada."""
import re

import boe
import textos

NORMATIVA = re.compile(r'normativa|legislaci|\bley(es)?\b', re.I)
SALUD = re.compile(r'postura|ergon|riesgos laborales|seguridad[,y ]+(y )?salud|higiene postural|prevención de riesgos', re.I)

NORMA = re.compile(r'Real Decreto|\bRD\b|\bLey \d', re.I)


def atribuciones_falsas(texto, fuente):
    """Frases que citan una norma junto a una cifra o una altura que la norma no recoge."""
    malas = []
    for f in re.split(r'(?<=[.!?])\s+|\n', texto):
        if not NORMA.search(f):
            continue
        resto = re.sub(r'\d+/\d{4}|\b\d+ de \w+', '', f)
        if any(not re.search(rf'\b{n}\b', fuente) for n in re.findall(r'\d+', resto)) or re.search(r'altura de (?:los|sus) ojos|nivel de los ojos|\banual|\bmensual|\bsemanal|cada (?:año|mes|semana|hora|media|poco)', f, re.I):
            malas.append(f)
        elif any(n not in fuente for n in re.findall(r'\d+/\d{4}', f)):
            malas.append(f)
    return malas


def _tramo(boe_id, desde, hasta):
    """Párrafos entre el que empieza por `desde` y el que empieza por `hasta`."""
    textos = [t.strip() for _, t in boe.parrafos(boe.documento(boe_id))]
    for i in (k for k, t in enumerate(textos) if t.startswith(desde)):
        j = next((k for k in range(i + 1, len(textos)) if textos[k].startswith(hasta)), len(textos))
        if j > i + 1:  # si no, es la línea del índice de la ley
            return '\n'.join(textos[i:j])
    raise ValueError(f'No se encuentra «{desde}» en {boe_id}')


# Fichas con datos que el modelo confunde. Las revisa una persona: están en fichas/, donde se añaden las de otras materias.
ES_ORTOGRAFIA = re.compile(r'siglas|abreviaturas|ortogr|gramatical|puntuación|proceso de corrección$', re.I)
# Por partes: cada punto del temario recibe solo sus reglas, para que no se repitan en todos.
ORTOGRAFIA = textos.fichas('ortografía')
FICHAS = textos.fichas()


def para(titulo, tema='', parte=None):
    """(citas, texto) para un apartado; vacíos si no hay fuente preparada. `parte`: solo las reglas de ese punto."""
    citas, partes = [], []
    if SALUD.search(titulo):
        citas.append('Real Decreto 488/1997, de 14 de abril, sobre trabajo con pantallas de visualización (BOE-A-1997-8671)')
        partes.append('REAL DECRETO 488/1997, ANEXO\n' + _tramo('BOE-A-1997-8671', '1. Equipo', '3. Interconexión'))
        if NORMATIVA.search(titulo):
            citas.append('Ley 31/1995, de 8 de noviembre, de Prevención de Riesgos Laborales (BOE-A-1995-24292)')
            partes = ['LEY 31/1995\n' + _tramo('BOE-A-1995-24292', 'Artículo 15.', 'Artículo 16.')
                      + '\n' + _tramo('BOE-A-1995-24292', 'Artículo 29.', 'Artículo 30.'),
                      'REAL DECRETO 488/1997\n' + _tramo('BOE-A-1997-8671', 'Artículo 3.', 'Artículo 6.'), *partes,
                      'REAL DECRETO 486/1997\n' + _tramo('BOE-A-1997-8669', 'Artículo 3.', 'Artículo 4.') + '\n' + _tramo('BOE-A-1997-8669', 'Artículo 5.', 'Artículo 6.')
                      + '\nANEXO III\n' + _tramo('BOE-A-1997-8669', 'ANEXO III', 'ANEXO IV')]
            citas.append('Real Decreto 486/1997, de 14 de abril, sobre seguridad y salud en los lugares de trabajo (BOE-A-1997-8669)')
    if re.search(r'confidencialidad|protección de datos', titulo, re.I):
        citas.append('Ley Orgánica 3/2018, de 5 de diciembre, de Protección de Datos Personales y garantía de los derechos digitales (BOE-A-2018-16673)')
        partes.append('LEY ORGÁNICA 3/2018\n' + _tramo('BOE-A-2018-16673', 'Artículo 5.', 'Artículo 6.'))
    partes += [f for patron, f in FICHAS if patron.search(titulo) or patron.search(tema)]
    if ES_ORTOGRAFIA.search(titulo):
        partes += [f for patron, f in ORTOGRAFIA if parte is None or patron.search(parte)]
    return citas, '\n\n'.join(partes)
