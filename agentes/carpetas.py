"""Subagente de carpetas: familia profesional / certificado / módulo / unidad formativa."""
import re

# Las tres primeras letras del código dicen la familia. En el BOE el mismo nombre aparece escrito de varias formas.
FAMILIAS = {
    'ADG': 'Administración y gestión', 'AFD': 'Actividades físicas y deportivas', 'AGA': 'Agraria', 'ARG': 'Artes gráficas',
    'ART': 'Artes y artesanías', 'COM': 'Comercio y marketing', 'ELE': 'Electricidad y electrónica', 'ENA': 'Energía y agua',
    'EOC': 'Edificación y obra civil', 'FME': 'Fabricación mecánica', 'HOT': 'Hostelería y turismo', 'IEX': 'Industrias extractivas',
    'IFC': 'Informática y comunicaciones', 'IMA': 'Instalación y mantenimiento', 'IMP': 'Imagen personal', 'IMS': 'Imagen y sonido',
    'INA': 'Industrias alimentarias', 'MAM': 'Madera, mueble y corcho', 'MAP': 'Marítimo-pesquera', 'QUI': 'Química', 'SAN': 'Sanidad',
    'SEA': 'Seguridad y medio ambiente', 'SSC': 'Servicios socioculturales y a la comunidad', 'TCP': 'Textil, confección y piel',
    'TMV': 'Transporte y mantenimiento de vehículos', 'VIC': 'Vidrio y cerámica',
}
# Largo de los nombres: con la familia delante, la ruta completa tiene que caber en los 260 caracteres que admite Word.
CERTIFICADO, BLOQUE = 40, 35


def nombre_carpeta(codigo, nombre, maximo):
    """CODIGO_NOMBRE válido en Windows. Se acorta por palabras para no pasar del límite de 260 caracteres de la ruta."""
    n = re.sub(r'\s+', ' ', re.sub(r'[<>:"/\\|?*\x00-\x1f]', ' ', nombre)).strip()
    if len(n) > maximo:
        n = n[:maximo + 1].rsplit(' ', 1)[0]
    return f'{codigo}_{n}'.rstrip(' .,;')


def raiz(salida, codigo, nombre):
    """materiales/Familia profesional/CODIGO_Certificado"""
    return salida / FAMILIAS.get(codigo[:3], 'Otras familias') / nombre_carpeta(codigo, nombre, CERTIFICADO)


def crear(cert, raiz):
    """Crea las carpetas y devuelve (módulo, bloque, carpeta) de cada una, para saber qué va dentro."""
    destinos = []
    for m in cert['modulos']:
        dm = raiz / nombre_carpeta(m['codigo'], m['nombre'], BLOQUE)
        destinos.append((m, m, dm))
        destinos += [(m, u, dm / nombre_carpeta(u['codigo'], u['nombre'], BLOQUE)) for u in m['unidades']]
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
