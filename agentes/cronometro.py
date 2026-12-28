"""Ejercicio de velocidad: el redactor escribe los textos y el programa cuenta las pulsaciones y hace las cuentas."""
import math
import re

PIDE = re.compile(r'pulsaciones por minuto', re.I)
IDIOMAS = (('espanol', 'español'), ('ingles', 'inglés'), ('frances', 'francés'))
MINIMO, OBJETIVO, ERROR = 300, 325, 5  # los del programa oficial


def defectos(e):
    d = []
    for clave, idioma in IDIOMAS:
        t = e['textos'][clave]
        if not 300 <= len(t) <= 700:
            d.append(f'el texto en {idioma} tiene {len(t)} caracteres; debe tener entre 350 y 600')
        if re.search(r'[\u0400-\u04ff\u0600-\u06ff\u3040-\u30ff\u4e00-\u9fff]|\*\*|\n', t):
            d.append(f'el texto en {idioma} lleva caracteres raros o saltos de línea; escríbelo seguido')
    if len(re.findall(r'\b(?:the|and|of|to)\b', e['textos']['ingles'], re.I)) < 4:
        d.append('el segundo texto no está en inglés')
    if len(re.findall(r'\b(?:le|la|les|des|et|du)\b', e['textos']['frances'], re.I)) < 4 or not re.search('[éèêàç]', e['textos']['frances']):
        d.append('el tercer texto no está en francés')
    return d


def _n(x):
    return f'{x:.1f}'.replace('.', ',')


def montar(e):
    """Datos, tareas y solución. Se llama otra vez si la revisión cambia algún texto."""
    textos = [(idioma, e['textos'][clave], len(e['textos'][clave])) for clave, idioma in IDIOMAS]
    e['datos'] = [f'Texto en {idioma} ({n} pulsaciones, contando una por carácter, también los espacios): {t}' for idioma, t, n in textos]
    e['tareas'] = ['Copia cada texto sin mirar las teclas y cronometra cuántos segundos tardas. Cuando termines, compara con el original y cuenta los errores.',
                   'Calcula tu velocidad en cada texto: pulsaciones del texto × 60 / segundos. Calcula también el porcentaje de error: errores / pulsaciones del texto × 100.',
                   f'Decide si cumples el objetivo de {MINIMO} a {OBJETIVO} pulsaciones por minuto con un {ERROR} % de errores como máximo. Si no lo cumples, di si te falta velocidad o precisión y repite ese texto.']
    n, s = textos[0][2], math.ceil(textos[0][2] * 60 / 250)
    fallos = round(n * 0.03)
    e['solucion'] = ['El resultado es personal. Para cumplir el objetivo: ' + '; '.join(
                         f'texto en {idioma}, {math.floor(k * 60 / MINIMO)} segundos como máximo y no más de {math.floor(k * ERROR / 100)} errores' for idioma, _, k in textos) + '.',
                     f'Ejemplo con el texto en español: {n} pulsaciones en {s} segundos son {n} × 60 / {s} = {_n(n * 60 / s)} pulsaciones por minuto; con {fallos} errores, {fallos} / {n} × 100 = {_n(fallos * 100 / n)} %.',
                     f'Hay que cumplir las dos condiciones a la vez. En el ejemplo anterior la precisión es suficiente, pero falta velocidad porque no llega a {MINIMO}. Si se supera el {ERROR} % de errores, primero se mejora la precisión, aunque se vaya más despacio.']
    return e
