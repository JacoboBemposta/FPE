"""Subagente de carpetas: una por módulo y, dentro, una por unidad formativa."""
import re


def nombre_carpeta(codigo, nombre, maximo):
    """CODIGO_NOMBRE válido en Windows. Se acorta por palabras para no pasar del límite de 260 caracteres de la ruta."""
    n = re.sub(r'\s+', ' ', re.sub(r'[<>:"/\\|?*\x00-\x1f]', ' ', nombre)).strip()
    if len(n) > maximo:
        n = n[:maximo + 1].rsplit(' ', 1)[0]
    return f'{codigo}_{n}'.rstrip(' .,;')


def crear(cert, raiz):
    """Crea las carpetas y devuelve (módulo, bloque, carpeta) de cada una, para saber qué va dentro."""
    destinos = []
    for m in cert['modulos']:
        dm = raiz / nombre_carpeta(m['codigo'], m['nombre'], 45)
        destinos.append((m, m, dm))
        destinos += [(m, u, dm / nombre_carpeta(u['codigo'], u['nombre'], 45)) for u in m['unidades']]
    for _, _, d in destinos:
        d.mkdir(parents=True, exist_ok=True)
    return destinos
