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


def elegir(modulos, solo):
    """Códigos de los bloques que abarca lo pedido: un módulo incluye todas sus unidades. ValueError si algo no es del certificado."""
    todos = {b['codigo']: [b['codigo'], *(u['codigo'] for u in b.get('unidades') or [])] for m in modulos for b in (m, *m['unidades'])}
    elegidos = []
    for pedido in solo:
        suyo = todos.get(pedido) or next((v for k, v in todos.items() if k.startswith(pedido + '_')), None)
        if not suyo:
            raise ValueError(f"{pedido} no está en el programa oficial. Sus módulos y unidades son: {', '.join(todos)}")
        elegidos += [c for c in suyo if c not in elegidos]
    return elegidos


def parte(destinos, codigos):
    """Los destinos de esos códigos, más el módulo al que pertenece cada unidad: su programa va en el paquete."""
    return [(m, b, d) for m, b, d in destinos if b['codigo'] in codigos or (b is m and any(u['codigo'] in codigos for u in m['unidades']))]
