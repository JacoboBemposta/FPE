"""Comprobaciones fijas de los ejercicios, sin modelo: operaciones, cuántos elementos hay y qué dedo pulsa cada tecla.

Solo avisan cuando no hay duda; ante una redacción que no se entiende, callan.
"""
import re

NUM = r'\d{1,3}(?:[ .\u00a0\u202f]\d{3})+(?:,\d+)?|\d+(?:,\d+)?'
OPERACION = re.compile(rf'(?<![\d,.×x*/÷+−–-])(?<![×x*/÷+−–-] )(?P<izq>(?:{NUM})(?:\s*[×*/÷+−–-]\s*(?:{NUM}))+)\s*(?P<signo>[=≈])\s*(?P<res>{NUM})(?![\d/])(?P<cola>\s*(?:%|h\b|horas?\b|min\b|minutos?\b)?)')
NOMBRES = ('cero', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez', 'once', 'doce')
CUANTOS = '|'.join(NOMBRES[2:]) + r'|\d{1,2}'
DEDOS = {'meñique': 'AQZÑP', 'anular': 'SWXLO', 'medio': 'DECKI', 'índice': 'FGRTVBJHUYMN'}
COLUMNAS = {'741': 'índice', '852': 'medio', '963': 'anular'}
DEDO = re.compile(r'\b(meñique|anular|medio|corazón|índice)s?\b', re.I)
LETRA = re.compile(r'(?:^|(?:\b(?:y|e|en|la|las|tecla|teclas|letra|letras|desde|pulsa|a|acciona)|[,:—–-])\s+)([A-ZÑ])(?![\wáéíóúÁÉÍÓÚ+«»-])')


def _n(t):
    return float(re.sub(r'[ .\u00a0\u202f]', '', t).replace(',', '.')) if not re.fullmatch(r'\d+(?:,\d+)?', t) else float(t.replace(',', '.'))


def _cuantos(t):
    return NOMBRES.index(t.lower()) if t.lower() in NOMBRES else int(t)


def operaciones(texto):
    """«4 × 200 = 1 000»: el resultado no sale."""
    mal = []
    for m in OPERACION.finditer(texto):
        if m['cola'].strip() and m['cola'].strip() != '%':  # «90 / 60 = 1 h 30 min»
            continue
        piezas = re.findall(rf'{NUM}|[×*/÷+−–-]', m['izq'])
        cuenta = ''.join({'×': '*', '÷': '/', '−': '-', '–': '-'}.get(p, p) if not p[0].isdigit() else repr(_n(p)) for p in piezas)
        try:
            vale = eval(cuenta, {'__builtins__': {}})  # solo números y signos
        except ZeroDivisionError:
            continue
        dado = _n(m['res'])
        margen = max(0.011 * abs(vale), 0.006) if '/' in cuenta or m['signo'] == '≈' else 0.006
        if min(abs(vale - dado), abs(vale * 100 - dado) if m['cola'].strip() == '%' else 9e9) > margen:
            mal.append(f'la operación «{m[0].strip()}» está mal: da {vale:g}'.replace('.', ','))
    return mal


def porcentajes(texto):
    """«5 errores en 180 expedientes, un 2,7 %»: es un 2,8 %. Solo avisa si el dato se queda cerca de una cuenta del propio texto."""
    totales = {_n(m[1]) for m in re.finditer(rf'(?<![\d,.])({NUM}) (?!errores?\b|fallos?\b|%)[a-záéíóúñ]{{4,}}', texto)}
    marcas = list(re.finditer(r'(?<![\d,.])(\d+) (?:errores?|fallos?)\b', texto))
    mal = []
    for i, m in enumerate(marcas):
        hasta = marcas[i + 1].start() if i + 1 < len(marcas) else len(texto)
        p = re.search(r'(?<![\d,.])(\d+(?:,\d+)?) ?%', texto[m.end():min(hasta, m.end() + 160)])
        if not p or re.search(r'máximo|objetivo|menos de|hasta|supera|límite', texto[m.end():m.end() + p.start()], re.I):
            continue
        dado, cifras = _n(p[1]), len(p[1].partition(',')[2])
        cuentas = [100 * int(m[1]) / t for t in totales if t > int(m[1])]
        if any(abs(c - dado) <= 0.5 * 10 ** -cifras + 1e-9 for c in cuentas):
            continue
        cerca = [c for c in cuentas if abs(c - dado) <= 0.12 * c]
        if cerca:
            bueno = min(cerca, key=lambda c: abs(c - dado))
            mal.append(f"el porcentaje «{p[0]}» está mal calculado: {m[0]} dan un {bueno:.{max(cifras, 1)}f} %".replace('.', ','))
    return mal


def cantidades(e):
    """El enunciado anuncia un número de elementos y la lista trae otro."""
    mal, dicho = [], ' '.join([e['situacion'], *e['tareas']])
    etiquetas = {}
    for x in e['datos']:
        if m := re.match(r'([A-ZÁÉÍÓÚ][a-záéíóúñ]+) (\d{1,2})\b\s*[:–—(-]', x):
            etiquetas.setdefault(m[1].lower(), set()).add(int(m[2]))
    for palabra, hay in etiquetas.items():
        if len(hay) < 2:
            continue
        for m in re.finditer(rf'\b(?:lote de|los|las|estos|estas)\s+({CUANTOS})\s+{palabra}(?:s|es)\b', dicho, re.I):
            if _cuantos(m[1]) > len(hay) or (_cuantos(m[1]) != len(hay) and m[0].lower().startswith('lote')):
                mal.append(f'anuncia «{m[0]}» y en los datos hay {len(hay)}')
    for m in re.finditer(rf'\blos ({CUANTOS}) (?:elementos|datos)(?P<todos> (?:de la lista|anteriores))?', dicho, re.I):
        if _cuantos(m[1]) > len(e['datos']) or (m['todos'] and _cuantos(m[1]) != len(e['datos'])):
            mal.append(f"anuncia «{m[0]}» y en la lista hay {len(e['datos'])}")
    return mal


def objetivos(e):
    """Objetivo de cada persona por número de personas = objetivo del equipo."""
    t = '\n'.join([e['situacion'], *e['datos']])
    uno = re.search(rf'objetivo individual[^\n]{{0,30}}?\b({NUM}) (\w+) (diari\w+|semanal\w*|mensual\w*|al día|al mes)', t, re.I)
    todos = re.search(rf'objetivo (?:de(?:l)? equipo|colectivo)[^\n]{{0,30}}?\b({NUM}) (\w+) (diari\w+|semanal\w*|mensual\w*|al día|al mes)', t, re.I)
    gente = {_cuantos(x) for x in re.findall(rf'\b({CUANTOS}) (?:personas|miembros|grabador\w+|operador\w+|operari\w+)', t, re.I)}
    if uno and todos and len(gente) == 1 and uno[2] == todos[2] and uno[3] == todos[3]:
        n = gente.pop()
        if n * _n(uno[1]) != _n(todos[1]):
            return [f'{n} personas con {uno[1]} {uno[2]} cada una suman {n * _n(uno[1]):g}, no {todos[1]}']
    return []


def dedos(texto):
    """Letras y columnas del numérico asignadas a un dedo que no es el suyo."""
    mal = []

    def mirar(letra, dedo, trozo):
        dedo = {'corazón': 'medio'}.get(dedo.lower(), dedo.lower())
        suyo = next((d for d, l in DEDOS.items() if letra in l), dedo)
        if suyo != dedo:
            mal.append(f'la tecla {letra} es del dedo {suyo}, no del {dedo}: «{trozo.strip()[:80]}»')

    for m in re.finditer(r'(?<![\w«])([A-ZÑa-zñ]) \((meñique|anular|medio|corazón|índice)\b', texto):
        mirar(m[1].upper(), m[2], m[0] + ')')
    for trozo in re.split(r'[;.,\n]', re.sub(r'\([^()]*\)', '', texto)):
        fichas = {x.lower() for x in DEDO.findall(trozo)}
        if len(fichas) != 1 or re.search(r'mayús|contrari|nunca|\bno\b|\b(?:el|al|del) (?:derecho|izquierdo)\b', trozo, re.I):
            continue
        for x in re.finditer(r'(?<!\d)(\d)-(\d)-(\d)(?!\d|-)', trozo):
            suyo = COLUMNAS.get(x[1] + x[2] + x[3])
            if suyo and suyo != {'corazón': 'medio'}.get(next(iter(fichas)), next(iter(fichas))):
                mal.append(f'la columna {x[0]} es del dedo {suyo}: «{trozo.strip()[:80]}»')
        limpio = trozo.strip()
        if re.match(r'[AYEOU] (?!y\b|e\b|el\b|la\b|los\b|se\b|con\b)|Y (?:el|la|los)\b', limpio):  # «A ambos…», «Y el anular…»
            limpio = limpio[2:]
        for x in LETRA.finditer(limpio):
            mirar(x[1], next(iter(fichas)), trozo)
    return list(dict.fromkeys(mal))


def ejercicio(e):
    sol = '\n'.join(e['solucion'])
    return [*operaciones(sol), *cantidades(e), *objetivos(e), *dedos(sol)]
