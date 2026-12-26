"""Controles automáticos, sin IA: pares iguales, muestras de error y datos de los ejercicios."""
import re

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


def ejemplo(texto):
    d = []
    if m := ETIQUETA.search(texto):
        d.append(f'contiene la etiqueta «{m[0]}»; escribe solo el relato')
    if m := NO_CAMBIA.search(texto) or LEE_Y_DEJA.search(texto) or COMPARA_IGUAL.search(texto):
        d.append(f'corrige un dato y lo deja igual: «{m[0]}»')
    return d


BUSCA_ERRORES = re.compile(r'\b(?:corr[ei][gj]\w+|errores|erróne[oa]s?|incorrect[oa]s?|mal escrit[oa]s?)\b', re.I)
SIN_BASE = re.compile(r'(?:normas?|reglas?|protocolos?|formatos?|criterios?|política) (?:establecid[oa]s? )?(?:de|por) la empresa|convi[eé]rt\w*|convertir\b|tipo de cambio', re.I)


INGLES = re.compile(r'\b(?:whose|which|[a-z]{4,}ly)\b')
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
    if len(e['solucion']) != len(e['tareas']):
        d.append('debe tener una solución por tarea')
    return d
