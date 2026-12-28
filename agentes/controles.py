"""Controles automáticos, sin IA: pares iguales, muestras de error y datos de los ejercicios."""
import re

import reglas

COMILLAS = re.compile(r'«[^»]*»|“[^”]*”|"[^"\n]*"|(?<!\w)\'[^\'\n]{1,60}\'(?!\w)')
_PIEZA = r'[«“"\']?(?P<x>[^\s«»“”"\'(),;:](?:[^«»“”"(),;:\n]{0,40}?[^\s«»“”"\'(),;:])?)[»”"\']?'
_IGUAL = r'[«“"\']?(?P=x)[»”"\']?(?=\s*(?:[),.;:?!\]]|$))'
PARES = [re.compile(r'(?<![\w-])' + _PIEZA + r'(?: \(correct[oa]\))?,?\s*\(?(?:y no|no|en lugar de|en vez de|pero no|sino)\s+(?:como\s+)?' + _IGUAL),
         re.compile(r'[«“"](?P<x>[^«»“”"\n]{2,60})[»”"] \((?:in)?correct[oa]\)[^.\n]{0,40}?[«“"](?P=x)[»”"] \((?:in)?correct[oa]\)')]


def pares_iguales(texto):
    """«trans-cripción (no trans-cripción)»: lo correcto y lo incorrecto son lo mismo."""
    return [m[0] for p in PARES for m in p.finditer(texto) if len(m['x']) > 2]


def en_muestra(texto, a, b):
    """El tramo a-b cae dentro de un texto entre comillas: es una muestra y no se corrige."""
    return any(m.start() < b and a < m.end() for m in COMILLAS.finditer(texto))


ETIQUETA = re.compile(r'\bdato_\w+')
NO_CAMBIA = re.compile(r'(?:[Cc]orr[ei][gj]|cambi|ajust|sustitu|modific)\w*[^.\n]{0,40}?[«“"](?P<x>[^«»“”"\n]+)[»”"] (?:a|por|como) [«“"](?P=x)[»”"]')


LEE_Y_DEJA = re.compile(r'[«“"](?P<x>[^«»“”"\n]+)[»”"][^«»“”".\n]{0,60}?(?:[Cc]orr|[Cc]ambi|[Aa]just|[Ss]ustitu|[Mm]odific)\w*[^«»“”".\n]{0,40}? (?:a|por|como) [«“"](?P=x)[»”"]')

COMPARA_IGUAL = re.compile(r'[«“"](?P<x>[^«»“”"\n]{3,60})[»”"][^«»“”"\n]{0,30}?(?:pero|aunque|mientras que|cuando)[^«»“”"\n]{0,30}?original[^«»“”"\n]{0,20}?[«“"](?P=x)[»”"]')


def sin_correcciones_vacias(texto):
    """Quita las frases que «corrigen» un dato dejándolo igual. No se toca nada si se quedaría sin la mitad del texto."""
    frases = re.split(r'(?<=[a-záéíóú»)€\d][.!?])\s+(?=[A-ZÁÉÍÓÚ¿¡])', texto)
    buenas = ' '.join(f for f in frases if not NO_CAMBIA.search(f) and not LEE_Y_DEJA.search(f))
    return buenas if len(buenas) > len(texto) / 2 else texto


MISMA_CITA = re.compile(r'«([^»]+)»[^«».]{0,20}\b(?:en (?:lugar|vez) de|por)\s+«\1»')


def ejemplo(texto):
    d = []
    if m := ETIQUETA.search(texto):
        d.append(f'contiene la etiqueta «{m[0]}»; escribe solo el relato')
    if m := NO_CAMBIA.search(texto) or LEE_Y_DEJA.search(texto) or COMPARA_IGUAL.search(texto) or MISMA_CITA.search(texto):
        d.append(f'corrige un dato y lo deja igual: «{m[0]}»')
    return d


_LETRAS = {'ç': 'ç', 'ñ': 'ñ', 'diéresis': 'üïäöë', 'ü': 'ü'}
_LETRA = r'(?:la (?:letra )?|una |letra )?(?P<l>ç|ñ|ü|diéresis)(?!\w)'
_CITA = r'[«“"](?P<w>[^«»“”"\n]{3,40})[»”"]'
CON_LETRA = [re.compile(r'(?<!\w)' + _LETRA + r'(?P<medio>[^«»“”"\n.;]{0,60}?\b(?:palabras?|nombres?|apellidos?|ejemplo|como)\b[^«»“”"\n.;]{0,20}?|\s*\()' + _CITA, re.I),
             re.compile(r'(?:palabras?|nombres?|apellidos?)\s+(?:propi[oa]s?\s+)?(?:con|que (?:llevan?|contienen?|tienen?))\s+' + _LETRA + r'(?P<medio>[^«»“”"\n.;]{0,30}?)' + _CITA, re.I),
             re.compile(_CITA + r'(?P<medio>[^«»“”"\n.;]{0,40}?\b(?:con|contiene|lleva|tiene|incluye)\s+)' + _LETRA, re.I)]
_NIEGA = re.compile(r'\b(?:no|sin|ni|falta|debe|debería|debía)\b', re.I)


def letras_falsas(texto):
    """[(palabra, letra)]: se dice que una palabra lleva ç, ñ o diéresis y no es verdad."""
    malas = []
    for p in CON_LETRA:
        for m in p.finditer(texto):
            letra = m['l'].lower()
            if not _NIEGA.search(m['medio']) and not _NIEGA.search(texto[max(0, m.start() - 12):m.start()]) and not set(_LETRAS[letra]) & set(m['w'].lower()):
                malas.append((m['w'], letra))
    return list(dict.fromkeys(malas))


def aviso_letras(texto):
    return [f'dice que «{w}» lleva {l}, y no es verdad; usa una palabra que la lleve o quita esa afirmación' for w, l in letras_falsas(texto)[:3]]


BUSCA_ERRORES = re.compile(r'\b(?:corr[ei][gj]\w+|errores|erróne[oa]s?|incorrect[oa]s?|mal escrit[oa]s?)\b', re.I)
SIN_BASE = re.compile(r'(?:normas?|reglas?|protocolos?|formatos?|criterios?|política) (?:establecid[oa]s? )?(?:de|por) la empresa|convi[eé]rt\w*|convertir\b|tipo de cambio', re.I)


INGLES = re.compile(r'\b(?:whose|which|[a-z]{4,}ly|[a-z]{3,}tions?|[a-z]{3,}stances?)\b')
VACILA = re.compile(r'\bRevisemos\b|en realidad,? (?:ambos|coinciden)|en el planteamiento|no hay (?:ningún )?error(?:es)? entre|[Tt]odas las líneas coinciden')


def en_ingles(texto):
    """Palabras inglesas que el modelo cuela a veces en una frase en español."""
    return [m[0] for m in INGLES.finditer(COMILLAS.sub('', texto))]


def _sin_diferencias(datos):
    """El ejercicio pide comparar original y grabado, pero son iguales en todas las parejas."""
    parejas = {}
    for x in datos:
        if (m := re.match(r'(?P<antes>[^:]*?)\b(?P<que>original|grabado|registrado|copia)\b(?P<resto>[^:]*):(?P<valor>.+)', x, re.I | re.S)):
            parejas.setdefault(m['resto'].strip(' ,').lower(), {})[m['que'].lower() == 'original'] = m['valor'].strip()
    completas = [p for p in parejas.values() if len(p) == 2]
    return len(completas) >= 2 and all(p[True] == p[False] for p in completas)


def lineas(e, dudosas):
    """Defectos de las líneas correctas de un ejercicio de errores."""
    d = []
    if len({x.lower() for x in e['lineas']}) < len(e['lineas']):
        d.append('hay líneas repetidas; todas deben ser distintas')
    if dudosas:
        d.append('estas líneas ya llevan un error y tienen que estar bien escritas: ' + ' / '.join(dudosas[:4]))
    return d


CORTADA = re.compile(r'(?:^|\s)(?:de|del|a|al|en|el|la|los|las|un|una|y|o|con|por|para|que|según)\s*[.:]?$', re.I)


def estructura(e):
    """Lo que hace imposible un ejercicio: tareas cortadas o que no casan con las soluciones."""
    d = []
    if cortas := [t for t in e['tareas'] if len(t.split()) < 4 or CORTADA.search(t)]:
        d.append('tiene tareas cortadas o sin sentido: ' + ' / '.join(f'«{t}»' for t in cortas))
    if len(e['solucion']) != len(e['tareas']):
        d.append('debe tener una solución por tarea')
    return d + reglas.ejercicio(e)


def caso(e, otro=None, libre=False):
    """Defectos de un ejercicio sin errores que buscar: decidir, clasificar, ordenar o planificar."""
    d = []
    if len({x.strip().lower() for x in e['datos']}) < len(e['datos']):
        d.append('repite datos; todos deben ser distintos')
    if not libre and (m := BUSCA_ERRORES.search(' '.join([e['situacion'], *e['tareas']]))):
        d.append(f'habla de «{m[0]}»; este ejercicio no es de buscar ni corregir errores')
    if m := SIN_BASE.search(' '.join(e['tareas'])):
        d.append(f'pide «{m[0]}», pero no da lo necesario para hacerlo; quita esa tarea')
    dado = ' '.join([e['situacion'], *e['datos'], *e['tareas']])
    if fuera := [p for p in re.findall(r'\d+(?:,\d+)?(?= ?%)', ' '.join(e['solucion'])) if not re.search(rf'(?<!\d){p}(?!\d)', dado)]:
        d.append(f'la solución usa porcentajes que no están en los datos: {", ".join(fuera[:4])} %')
    if otro and sum(x.lower() in {y.lower() for y in otro['datos']} for x in e['datos']) >= 3:
        d.append(f'se parece demasiado al ejercicio «{otro["titulo"]}»; cambia los datos y la destreza')
    if _sin_diferencias(e['datos']):
        d.append('el original y lo grabado son iguales en todos los datos: no hay ningún error que encontrar; pon al menos tres diferencias')
    if m := VACILA.search(' '.join(e['solucion'])):
        d.append(f'la solución duda o no resuelve nada («{m[0]}»); comprueba los datos y da la respuesta definitiva')
    if m := en_ingles(' '.join([dado, *e['solucion']])):
        d.append(f'hay palabras en inglés: {", ".join(m[:3])}')
    d += aviso_letras('\n'.join([e['situacion'], *e['datos'], *e['tareas'], *e['solucion']]))
    return d + estructura(e)


VOSOTROS = re.compile(r'\b(?:\w+(?:áis|éis)|vosotr[oa]s|vuestr[oa]s?|\w+[aei]dl[oa]s?|(?:localiz|corrig|correg|entreg|anot|indic|compar|revis|grab|escrib|marc|señal|prepar|elabor|redact|identific|explic|calcul|clasific|comprob|complet|le|hac|eleg|propon|justific)[aei]d)\b', re.I)


def propuesta(p, otras=()):
    """Defectos de una actividad propuesta: tiene que ser breve y dejar los datos al docente."""
    d = [f'"{k}" tiene {n} palabras; debe tener entre {a} y {b}' for k, c, a, b in (('actividad', 'situacion', 20, 75), ('prepara', 'prepara', 3, 35), ('adaptar', 'adaptar', 10, 55))
         if not a <= (n := len(p[c].split())) <= b]
    if len(re.findall(r'\d+', p['situacion'])) > 2:
        d.append('lleva datos o cifras; eso lo pone el docente')
    if p['titulo'].lower() in {x.lower() for x in otras}:
        d.append('el título ya se ha usado')
    if m := VOSOTROS.search(p['situacion']):
        d.append(f'habla de «vosotros» («{m[0]}»); dirígete al alumnado de «tú»: recibes, corrige, entrega')
    return d
