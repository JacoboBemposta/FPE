"""Dibuja las diapositivas en un .pptx editable: formas onduladas, tarjetas con iconos, flujos, casos y retos."""
import math
import random
import re
from pathlib import Path

import comentarios
from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
from pptx.oxml import parse_xml
from pptx.oxml.ns import qn
from pptx.util import Inches, Pt

CARPETA_ICONOS = Path(__file__).parent / 'iconos'
ICONOS = sorted(f.stem for f in CARPETA_ICONOS.glob('*.png'))
W, H = 13.333, 7.5  # los 0,5 primeros (en pulgadas) quedan libres para los logotipos del centro
FONDO, TINTA, SUAVE = 'F5F6F7', '2B2F33', '5B646B'
AMARILLO, AZUL, GRIS, BLANCO, ROSA = 'E8CD6B', 'C8D7DE', 'D5D7D9', 'FFFFFF', 'EBD3CE'
LETRA = 'Segoe UI'
CENTRO, IZQ, DER = PP_ALIGN.CENTER, PP_ALIGN.LEFT, PP_ALIGN.RIGHT


def _color(c):
    return RGBColor.from_string(c)


def _lineas(texto, tam, ancho, negrita):
    """Líneas que ocupa un texto, calculadas por anchura media de letra."""
    cabe = ancho * 72 / (tam * (0.565 if negrita else 0.525) * (1.17 if texto.isupper() else 1))
    lineas, x = 1, 0
    for p in texto.split():
        if x and x + 1 + len(p) > cabe:
            lineas, x = lineas + 1, 0
        x += len(p) + bool(x)
        if len(p) > cabe:
            return 99
    return lineas


def _alto(parrafos, tam, ancho):
    return sum(_lineas(t, tam * f, ancho, b) * tam * f * 1.3 + 4 for t, b, f in parrafos if t) / 72


def tamano(parrafos, ancho, alto, maximo, minimo=11):
    """Letra más grande con la que caben todos. Cada párrafo es (texto, negrita, factor)."""
    t = maximo
    while t > minimo and _alto(parrafos, t, ancho - 0.1) > alto:
        t -= 0.5
    return t


class Lienzo:
    """Una diapositiva y las piezas para dibujarla."""

    def __init__(self, prs, n, pie, onda=True):
        self.s, self.n = prs.slides.add_slide(prs.slide_layouts[6]), n
        fondo = self.s.background.fill
        fondo.solid()
        fondo.fore_color.rgb = _color(FONDO)
        self.azar = random.Random(n * 7 + 1)
        if onda:
            colores = [(AMARILLO, AZUL), (AZUL, GRIS), (AZUL, AMARILLO), (GRIS, AZUL)][n % 4]
            self.mancha(W, 0.4, 2.1, colores[0])  # a la derecha, para que no quede debajo de los títulos
            self.mancha(0 if n % 2 else W, H, 2.1, colores[1])
        self.texto(0.45, 7.02, 8.6, 0.35, pie, 10, color=SUAVE, ancla=MSO_ANCHOR.MIDDLE)
        self.texto(W - 1.2, 7.02, 0.8, 0.35, str(n), 10, color=SUAVE, alin=DER, ancla=MSO_ANCHOR.MIDDLE)

    def mancha(self, cx, cy, r, color):
        """Forma orgánica recortada a los bordes de la diapositiva."""
        a, b, f, g = self.azar.uniform(.12, .2), self.azar.uniform(.05, .1), self.azar.uniform(0, 6), self.azar.uniform(0, 6)
        pts = []
        for i in range(90):
            t = 2 * math.pi * i / 90
            q = r * (1 + a * math.sin(2 * t + f) + b * math.sin(3 * t + g))
            pts.append((min(W, max(0, cx + 1.35 * q * math.cos(t))), min(H, max(0, cy + q * math.sin(t)))))
        return self.poligono(pts, color)

    def poligono(self, pts, color):
        c = self.s.shapes.build_freeform(int(pts[0][0] * 914400), int(pts[0][1] * 914400), 1.0)
        c.add_line_segments([(int(x * 914400), int(y * 914400)) for x, y in pts[1:]], close=True)
        f = c.convert_to_shape()
        self._pintar(f, color)
        return f

    @staticmethod
    def _pintar(f, color, borde=None, grosor=2.25, sombra=False):
        f.shadow.inherit = False
        if (e := f._element.find('.//' + qn('a:effectRef'))) is not None:
            e.set('idx', '0')  # sin la sombra del tema de Office
        if color:
            f.fill.solid()
            f.fill.fore_color.rgb = _color(color)
        else:
            f.fill.background()
        if borde:
            f.line.color.rgb, f.line.width = _color(borde), Pt(grosor)
        else:
            f.line.fill.background()
        if sombra:
            efecto = f._element.spPr.find(qn('a:effectLst'))
            efecto.append(parse_xml('<a:outerShdw xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" blurRad="110000" dist="45000" dir="5400000" algn="t" rotWithShape="0">'
                                    '<a:srgbClr val="2B2F33"><a:alpha val="22000"/></a:srgbClr></a:outerShdw>'))

    def caja(self, x, y, w, h, color=BLANCO, borde=None, sombra=True, radio=0.16, grosor=2.25):
        f = self.s.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(h))
        f.adjustments[0] = min(0.5, radio / min(w, h))
        self._pintar(f, color, borde, grosor, sombra)
        return f

    def circulo(self, cx, cy, r, color, borde=None, sombra=False):
        f = self.s.shapes.add_shape(MSO_SHAPE.OVAL, Inches(cx - r), Inches(cy - r), Inches(2 * r), Inches(2 * r))
        self._pintar(f, color, borde, 3, sombra)
        return f

    def icono(self, nombre, cx, cy, lado):
        f = CARPETA_ICONOS / f'{nombre}.png'
        if f.exists():
            p = self.s.shapes.add_picture(str(f), Inches(cx - lado / 2), Inches(cy - lado / 2), Inches(lado))
            p._element.nvPicPr.cNvPr.set('descr', f"Icono: {nombre.replace('_', ' ')}")

    def texto(self, x, y, w, h, partes, tam, color=TINTA, alin=IZQ, ancla=MSO_ANCHOR.TOP, negrita=False):
        """`partes`: un texto o una lista de (texto, negrita, factor de tamaño)."""
        if isinstance(partes, str):
            partes = [(partes, negrita, 1)]
        partes = [p for p in partes if p[0]]
        if not partes:
            return
        marco = self.s.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h)).text_frame
        marco.word_wrap, marco.vertical_anchor = True, ancla
        marco.margin_left = marco.margin_right = marco.margin_top = marco.margin_bottom = 0
        for i, (t, b, f) in enumerate(partes):
            p = marco.paragraphs[0] if i == 0 else marco.add_paragraph()
            p.alignment, p.space_after = alin, Pt(4 if i < len(partes) - 1 else 0)
            r = p.add_run()
            r.text = t
            r.font.size, r.font.bold, r.font.name, r.font.color.rgb = Pt(round(tam * f * 2) / 2), b, LETRA, _color(color)

    def titulo(self, t, entrada='', alin=None):
        alin = alin or (CENTRO if self.n % 2 else IZQ)
        t = t.upper()
        tam = tamano([(t, True, 1)], W - 1.6, 0.62, 32, 22)
        self.texto(0.8, 0.62, W - 1.6, 0.7, t, tam, alin=alin, ancla=MSO_ANCHOR.MIDDLE, negrita=True)
        if entrada:
            self.texto(1.2 if alin == CENTRO else 0.8, 1.34, W - (2.4 if alin == CENTRO else 1.6), 0.62, entrada, tamano([(entrada, False, 1)], W - 2.4, 0.6, 17, 13), color=SUAVE, alin=alin)

    def cierre(self, t):
        if t:
            self.caja(1.3, 6.12, W - 2.6, 0.74, AMARILLO if self.n % 3 else AZUL, radio=0.37)
            self.texto(1.75, 6.12, W - 3.5, 0.74, t, tamano([(t, True, 1)], W - 3.5, 0.66, 16, 11), alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE, negrita=True)

    def notas(self, t):
        self.s.notes_slide.notes_text_frame.text = t


def _zona(d):
    """Alto disponible entre el título y el cierre."""
    y = 2.05 if d.get('entrada') else 1.65
    return y, (5.9 if d.get('cierre') else 6.75) - y


def _tarjetas(l, d):
    e, (y, alto) = d['elementos'], _zona(d)
    n, hueco = len(e), 0.4
    if n == 4 and l.n % 2:  # rejilla de 2 x 2 con el icono a la izquierda
        w, h = 5.55, min(1.95, (alto - 0.3) / 2)
        y += (alto - 2 * h - 0.3) / 2
        partes = [[(x['titulo'], True, 1.1), (x['texto'], False, 1)] for x in e]
        t = min(tamano(p, w - 1.75, h - 0.24, 20) for p in partes)
        for i, x in enumerate(e):
            cx, cy = 0.92 + (i % 2) * (w + hueco), y + (i // 2) * (h + 0.3)
            l.caja(cx, cy, w, h)
            l.circulo(cx + 0.75, cy + h / 2, 0.47, AMARILLO if i in (0, 3) else AZUL)
            l.icono(x['icono'], cx + 0.75, cy + h / 2, 0.56)
            l.texto(cx + 1.45, cy + 0.12, w - 1.7, h - 0.24, partes[i], t, ancla=MSO_ANCHOR.MIDDLE)
        return
    w = {1: 7, 2: 4.6, 3: 3.65, 4: 2.8}[n]
    h = min(alto - 0.55, {2: 3.7}.get(n, 3.5))
    x0, y = (W - n * w - (n - 1) * hueco) / 2, y + 0.5 + (alto - 0.55 - h) / 2
    partes = [[(x['titulo'], True, 1.12), (x['texto'], False, 1)] for x in e]
    t = min(tamano(p, w - 0.5, h - 1.0, 23 if n == 2 else 20) for p in partes)
    color = n == 2 and l.n % 2 == 0
    for i, x in enumerate(e):
        cx, tono = x0 + i * (w + hueco), AMARILLO if i % 2 == 0 else AZUL
        l.caja(cx, y, w, h, tono if color else BLANCO, None if color else tono)
        l.circulo(cx + w / 2, y, 0.55, BLANCO if color else tono, tono if color else BLANCO, True)
        l.icono(x['icono'], cx + w / 2, y, 0.64)
        l.texto(cx + 0.25, y + 0.75, w - 0.5, h - 0.95, partes[i], t, alin=CENTRO)


def _pasos(l, d):
    e, (y, alto) = d['elementos'], _zona(d)
    n = len(e)
    paso = (W - 1.4) / n
    centro = lambda i: 0.7 + paso * (i + 0.5)
    eje = y + 0.95
    onda = lambda x: eje + 0.22 * math.sin(2 * math.pi * (x - centro(0)) / (2 * paso) + math.pi / 2)
    xs = [i * W / 120 for i in range(121)]
    l.poligono([(x, onda(x) - 0.1) for x in xs] + [(x, onda(x) + 0.1) for x in reversed(xs)], AMARILLO)
    partes = [[(x['titulo'], True, 1.1), (x['texto'], False, 1)] for x in e]
    arriba = y + 1.8
    h = y + alto - arriba
    t = min(tamano(p, paso - 0.5, h - 0.3, 20, 12) for p in partes)
    h = min(h, max(_alto(p, t, paso - 0.65) for p in partes) + 0.5)
    for i, x in enumerate(e):
        cx = centro(i)
        l.circulo(cx, onda(cx), 0.55, BLANCO, AZUL if i % 2 else AMARILLO, True)
        l.icono(x['icono'], cx, onda(cx), 0.6)
        l.circulo(cx + 0.45, onda(cx) - 0.45, 0.21, TINTA)
        l.texto(cx + 0.24, onda(cx) - 0.66, 0.42, 0.42, str(i + 1), 12, color=BLANCO, alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE, negrita=True)
        l.caja(cx - paso / 2 + 0.08, arriba, paso - 0.16, h)
        l.texto(cx - paso / 2 + 0.22, arriba + 0.15, paso - 0.44, h - 0.25, partes[i], t, alin=CENTRO)


def _tabla(l, d):
    e, (y, alto) = d['elementos'], _zona(d)
    n = len(e)
    h = min(1.05, (alto - 0.13 * (n - 1)) / n)
    y += (alto - n * h - 0.13 * (n - 1)) / 2
    t = min(min(tamano([(x['texto'], False, 1)], 6.9, h, 20, 12), tamano([(x['titulo'], True, 1)], 3.05, h, 20, 12)) for x in e)
    for i, x in enumerate(e):
        cy = y + i * (h + 0.13)
        l.caja(0.9, cy, W - 1.8, h)
        l.caja(0.9, cy, 4.25, h, AMARILLO if i % 2 == 0 else AZUL, sombra=False)
        l.circulo(1.45, cy + h / 2, min(0.36, h / 2 - 0.08), BLANCO)
        l.icono(x['icono'], 1.45, cy + h / 2, min(0.44, h - 0.35))
        l.texto(1.98, cy, 3.05, h, x['titulo'], t, ancla=MSO_ANCHOR.MIDDLE, negrita=True)
        l.texto(5.4, cy, 6.8, h, x['texto'], t, ancla=MSO_ANCHOR.MIDDLE)


def _bien_mal(l, d):
    e, (y, alto) = d['elementos'], _zona(d)
    w, h = 4.9, min(3.6, alto - 0.55)
    y += 0.5 + (alto - 0.55 - h) / 2
    partes = [[(x['titulo'], True, 1.12), (x['texto'], False, 1)] for x in e]
    t = min(tamano(p, w - 0.7, h - 1.1, 23) for p in partes)
    for i, (tono, icono) in enumerate(((ROSA, 'incorrecto'), (AMARILLO, 'correcto'))):
        x = W / 2 - w - 0.3 + i * (w + 0.6)
        l.caja(x, y, w, h, BLANCO, tono, grosor=4)
        l.circulo(x + w / 2, y, 0.52, tono, BLANCO, True)
        l.icono(icono, x + w / 2, y, 0.7)
        l.texto(x + 0.35, y + 0.75, w - 0.7, h - 0.95, partes[i], t, alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE)


def _destacado(l, d):
    x, (y, alto) = d['elementos'][0], _zona(d)
    h = min(alto - 0.1, 3.9)
    y += (alto - h) / 2
    l.caja(1.9, y, W - 3.8, h, AMARILLO if l.n % 2 else AZUL, radio=0.9)
    l.circulo(W / 2, y + 0.85, 0.55, BLANCO)
    l.icono(x['icono'], W / 2, y + 0.85, 0.68)
    partes = [(x['titulo'], True, 1), (x['texto'], False, 1)]
    l.texto(2.6, y + 1.55, W - 5.2, h - 1.8, partes, tamano(partes, W - 5.2, h - 1.85, 24, 13), alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE)


def _caso(l, d):
    l.caja(0.8, 1.7, 4.4, 4.95, AZUL, radio=0.35)
    l.circulo(3.0, 2.55, 0.52, BLANCO)
    l.icono('trabajo', 3.0, 2.55, 0.62)
    l.texto(1.15, 3.2, 3.7, 3.25, d['situacion'], tamano([(d['situacion'], True, 1)], 3.7, 3.2, 19), alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE, negrita=True)
    trozos = [('El problema', 'aviso', d['problema']) if d.get('hay_problema', True) else ('La tarea', 'lista', d['problema']), ('La acción', 'herramienta', d['accion']), ('El resultado', 'correcto', d['resultado'])]
    t = min(tamano([(x, False, 1)], 5.85, 1.1, 19) for *_, x in trozos)
    for i, (rotulo, icono, x) in enumerate(trozos):
        y = 1.88 + i * 1.65
        l.caja(5.6, y, 6.95, 1.47)
        l.caja(5.85, y - 0.18, 1.75, 0.38, AMARILLO, sombra=False, radio=0.19)
        l.texto(5.85, y - 0.18, 1.75, 0.38, rotulo, 13, alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE, negrita=True)
        l.icono(icono, 6.08, y + 0.8, 0.46)
        l.texto(6.5, y + 0.27, 5.85, 1.1, x, t, ancla=MSO_ANCHOR.MIDDLE)


def _corto(t, tope=45):
    """Primeras frases completas hasta el tope de palabras."""
    salida = ''
    for f in re.split(r'(?<=[.!?])\s+', t):
        if salida and len(f'{salida} {f}'.split()) > tope:
            break
        salida = f'{salida} {f}'.strip()
    return salida


def _retos(l, d):
    r = d['retos']
    w, h = (5.6 if len(r) == 2 else 8), 4.5
    x0 = (W - len(r) * w - 0.5 * (len(r) - 1)) / 2
    partes = [[*([(x['titulo'], True, 1.1)] if x['titulo'] else []), (_corto(x['texto']), False, 1)] for x in r]
    t = min(tamano(p, w - 0.8, h - 1.3, 21) for p in partes)
    for i in range(len(r)):
        x = x0 + i * (w + 0.5)
        l.caja(x, 1.95, w, h)
        l.caja(x + 0.35, 1.72, 1.75, 0.5, AZUL if i else AMARILLO, sombra=False, radio=0.25)
        l.texto(x + 0.35, 1.72, 1.75, 0.5, r[i].get('etiqueta', f"Reto {d['desde'] + i}"), 16, alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE, negrita=True)
        l.texto(x + 0.4, 2.4, w - 0.8, h - 1.2, partes[i], t, alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE)
        l.texto(x + 0.4, 6.05, w - 0.8, 0.3, r[i].get('pie', f"Manual, apartado {d['apartado']}, ejercicio {d['desde'] + i}"), 11, color=SUAVE, alin=CENTRO)


def _reflexion(l, d):
    p = d['preguntas']
    l.circulo(W / 2, 4.1, 2.75, AZUL)
    h = 2.25
    t = min(tamano([(x, False, 1)], 9.4, h - 0.3, 22, 14) for x in p)
    for i, x in enumerate(p):
        y = 1.65 + i * (h + 0.35)
        l.caja(1.5, y, W - 3, h)
        l.texto(1.95, y + 0.1, W - 3.9, h - 0.2, x, t, alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE)
        if i:
            l.caja(W / 2 - 3.5, y - 0.21, 7, 0.06, AMARILLO, sombra=False, radio=0.03)


def _indice(l, d):
    a = d['apartados']
    col = 2 if len(a) > 4 else 1
    filas = math.ceil(len(a) / col)
    w, h = (W - 1.8 - 0.35 * (col - 1)) / col, min(1.35, (5.0 - 0.18 * (filas - 1)) / filas)
    t = min(tamano([(x, True, 1)], w - 1.35, h - 0.2, 19) for x in a)
    y0 = 1.7 + (5.0 - filas * h - 0.18 * (filas - 1)) / 2
    for i, x in enumerate(a):
        cx, y = 0.9 + (i // filas) * (w + 0.35), y0 + (i % filas) * (h + 0.18)
        r = min(0.37, h / 2 - 0.06)
        l.caja(cx, y, w, h)
        l.circulo(cx + 0.55, y + h / 2, r, AMARILLO if i % 2 == 0 else AZUL)
        l.texto(cx + 0.55 - r, y + h / 2 - r, 2 * r, 2 * r, str(i + 1), min(18, r * 48), alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE, negrita=True)
        l.texto(cx + 1.12, y, w - 1.3, h, x, t, ancla=MSO_ANCHOR.MIDDLE, negrita=True)


def _portada(l, etiqueta, titulo, sub, icono):
    l.mancha(10.9, 3.95, 2.75, AMARILLO)
    l.circulo(10.2, 3.95, 2.35, AZUL, BLANCO)
    l.circulo(10.2, 3.95, 1.75, BLANCO, sombra=True)
    l.icono(icono, 10.2, 3.95, 1.9)
    l.caja(0.8, 1.35, max(1.6, 0.135 * len(etiqueta) + 0.5), 0.5, AMARILLO, radio=0.25, sombra=False)
    l.texto(0.8, 1.35, max(1.6, 0.135 * len(etiqueta) + 0.5), 0.5, etiqueta, 15, alin=CENTRO, ancla=MSO_ANCHOR.MIDDLE, negrita=True)
    titulo = titulo.upper()
    l.texto(0.8, 2.1, 5.7, 3.1, titulo, tamano([(titulo, True, 1)], 5.7, 3.0, 40, 20), ancla=MSO_ANCHOR.MIDDLE, negrita=True)
    l.texto(0.8, 5.4, 5.6, 1.1, sub, tamano([(sub, False, 1)], 5.6, 1.0, 18, 12), color=SUAVE)


DIBUJOS = {'tarjetas': _tarjetas, 'pasos': _pasos, 'tabla': _tabla, 'bien_mal': _bien_mal, 'destacado': _destacado,
           'caso': _caso, 'retos': _retos, 'reflexion': _reflexion, 'indice': _indice}


def _comentario(c):
    return f"Revisar: «{c['cita']}». {c['motivo']}" + (f" Se propuso: «{c['propuesta']}»." if c['propuesta'] else '')


def _aviso_docente(l, pendientes, total):
    """Segunda diapositiva: se ve al editar, pero está oculta y no se proyecta."""
    l.titulo('Aviso para el docente', 'Diapositiva oculta: no se proyecta. Bórrala cuando termines la revisión.')
    numeros = ', '.join(map(str, pendientes))
    if pendientes:
        quedan = f"El Revisor ha dejado {total} comentario{'s' if total != 1 else ''} en la{'s' if len(pendientes) > 1 else ''} diapositiva{'s' if len(pendientes) > 1 else ''} {numeros}. Son posibles errores que no ha podido corregir con seguridad."
    else:
        quedan = 'El Revisor no ha dejado comentarios. Aun así, puede habérsele escapado algún error.'
    partes = [('Es un borrador', 'Esta presentación se ha generado con inteligencia artificial a partir del manual y puede contener errores. Revisa cada diapositiva antes de usarla en clase.'),
              ('Qué queda pendiente', quedan),
              ('Cómo se revisa', 'Abre Revisar > Mostrar comentarios. Corrige la diapositiva y elimina el comentario. Las notas llevan el texto completo del manual para comparar.')]
    t = min(tamano([(a, True, 1.1), (b, False, 1)], 10.6, 1.35, 18) for a, b in partes)
    for i, (a, b) in enumerate(partes):
        y = 2.05 + i * 1.62
        l.caja(0.9, y, W - 1.8, 1.47, BLANCO, AMARILLO)
        l.texto(1.35, y + 0.06, W - 2.7, 1.35, [(a, True, 1.1), (b, False, 1)], t, ancla=MSO_ANCHOR.MIDDLE)
    l.s._element.set('show', '0')


def montar(cert, bloque, temas, ruta):
    """Une las diapositivas de todos los temas. `temas`: [[diapositiva, ...], ...] en orden. Devuelve cuántas hay."""
    prs = Presentation()
    prs.slide_width, prs.slide_height = Inches(W), Inches(H)
    prs.core_properties.title, prs.core_properties.author = f"{bloque['codigo']} {bloque['nombre']}", 'RedFPE'
    base = f"{bloque['codigo']} {bloque['nombre']}"
    aviso = 'Borrador generado con IA a partir del manual. Revisa cada diapositiva antes de usarla en clase: las notas llevan el texto completo del manual y los avisos.'
    l = Lienzo(prs, 1, 'Borrador generado con IA, pendiente de revisión docente', False)
    _portada(l, bloque['codigo'], bloque['nombre'], f"{cert['codigo']} · {cert['nombre']}", 'formacion')
    l.notas(aviso)
    con_comentarios = [(i, d['comentarios']) for i, d in enumerate((d for lista in temas for d in lista), 3) if d.get('comentarios')]
    l = Lienzo(prs, 2, base)
    _aviso_docente(l, [i for i, _ in con_comentarios], sum(len(c) for _, c in con_comentarios))
    n, hechas = 2, []
    for lista in temas:
        for d in lista:
            n += 1
            if d['tipo'] == 'portada':
                l = Lienzo(prs, n, base, False)
                _portada(l, f"Tema {d['tema']}", re.sub(r'^\d+(\.\d+)*[.\s)-]+', '', d['titulo']), bloque['nombre'], 'libro')
                continue
            l = Lienzo(prs, n, f"{base}{' · ' + d['apartado'] if d.get('apartado') else ''}")
            l.titulo(d['titulo'], d.get('entrada', ''))
            DIBUJOS[d['tipo']](l, d)
            l.cierre(d.get('cierre', ''))
            avisos = f"REVISAR ESTA DIAPOSITIVA: {'; '.join(d['pegas'])}\n\n" if d.get('pegas') else ''
            l.notas(avisos + d.get('notas', ''))
            hechas.append((l.s, [_comentario(c) for c in d.get('comentarios', [])]))
    comentarios.poner(prs, hechas)
    prs.save(ruta)
    return n
