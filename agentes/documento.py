"""Genera los .docx: uno por módulo o unidad formativa y un índice del certificado."""
import re
from datetime import date

from docx import Document
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

from boe import VINETA

AZUL = RGBColor(0x0F, 0x29, 0x42)


def _fondo(celda, color):
    f = OxmlElement('w:shd')
    f.set(qn('w:val'), 'clear')
    f.set(qn('w:fill'), color)
    celda._tc.get_or_add_tcPr().append(f)


def _tabla(doc, filas, anchos, cabecera=True):
    t = doc.add_table(rows=0, cols=len(anchos))
    t.style = 'Table Grid'
    t.alignment = WD_TABLE_ALIGNMENT.CENTER
    t.autofit = False
    for col, ancho in zip(t.columns, anchos):
        col.width = Cm(ancho)
    for n, fila in enumerate(filas):
        celdas = t.add_row().cells
        for i, (valor, ancho) in enumerate(zip(fila, anchos)):
            celdas[i].width = Cm(ancho)
            p = celdas[i].paragraphs[0]
            p.paragraph_format.space_after = Pt(2)
            tr = p.add_run(str(valor))
            tr.font.size = Pt(9.5)
            es_modulo = cabecera and str(fila[0])[:2] in ('MF', 'MP')
            if cabecera and n == 0:
                tr.bold, tr.font.color.rgb = True, RGBColor(255, 255, 255)
                _fondo(celdas[i], '0F2942')
            elif es_modulo or (not cabecera and i == 0):
                tr.bold = True
                _fondo(celdas[i], 'E8EEF4')
    if cabecera:
        rep = OxmlElement('w:tblHeader')
        rep.set(qn('w:val'), 'true')
        t.rows[0]._tr.get_or_add_trPr().append(rep)
    doc.add_paragraph()


def _punto(doc, texto, nivel, negrita=False):
    p = doc.add_paragraph(style='List Bullet' if nivel else None)
    p.paragraph_format.left_indent = Cm(0.7 * nivel + (0.4 if nivel else 0))
    p.paragraph_format.space_after = Pt(2 if nivel else 3)
    p.add_run(texto).bold = negrita
    return p


def _bloque(doc, b, nivel):
    if b['capacidades']:
        doc.add_heading('Capacidades y criterios de evaluación', nivel)
        for c in b['capacidades']:
            p = doc.add_paragraph()
            p.paragraph_format.keep_with_next = True
            p.add_run(f"{c['codigo']}: {c['texto']}").bold = True
            for ce in c['criterios']:
                p = doc.add_paragraph()
                p.paragraph_format.left_indent = Cm(0.7)
                p.paragraph_format.space_after = Pt(3)
                p.add_run(ce['codigo'] + ' ').bold = True
                p.add_run(ce['texto'])
                for d in ce['detalle']:
                    _punto(doc, re.sub('^' + VINETA, '', d), 2)
    if b['contenidos']:
        doc.add_heading('Contenidos', nivel)
        for c in b['contenidos']:
            _punto(doc, c['texto'], min(c['nivel'], 3), negrita=c['nivel'] == 0)


def _nuevo(titulo, pie):
    doc = Document()
    s = doc.sections[0]
    s.page_width, s.page_height = Cm(21), Cm(29.7)
    s.left_margin = s.right_margin = Cm(2.2)
    s.top_margin = s.bottom_margin = Cm(2)
    for x in doc.styles.element.iter(qn('w:lang')):  # para que Word y LibreOffice corrijan en español
        x.set(qn('w:val'), 'es-ES')
    doc.styles['Normal'].font.name = 'Calibri'
    doc.styles['Normal'].font.size = Pt(10.5)
    for n in ('Title', 'Heading 1', 'Heading 2', 'Heading 3'):
        e = doc.styles[n]
        e.font.name, e.font.color.rgb = 'Calibri', AZUL
        for a in ('asciiTheme', 'hAnsiTheme'):
            e.element.rPr.rFonts.attrib.pop(qn(f'w:{a}'), None)
    doc.styles['Title'].font.size = Pt(22)
    doc.core_properties.title = titulo
    doc.core_properties.author = 'RedFPE'
    s.footer.paragraphs[0].text = pie
    doc.add_heading(titulo, 0)
    return doc


def _tabla_bloques(doc, bloques):
    _tabla(doc, [('Código', 'Denominación', 'Horas'), *((b['codigo'], b['nombre'], b['horas']) for b in bloques)], (2.8, 11.8, 2))


def crear_bloque(cert, modulo, b, ruta):
    """Documento de un módulo o de una unidad formativa, con sus propios criterios y contenidos."""
    doc = _nuevo(f"{b['codigo']} · {b['nombre']}", f"{cert['codigo']} · {b['codigo']} · Fuente: BOE, {cert['boe_id']}")
    datos = [('Certificado', f"{cert['codigo']} {cert['nombre']}")]
    if b is not modulo:
        datos.append(('Módulo', f"{modulo['codigo']} {modulo['nombre']} ({modulo['horas']} h)"))
    _tabla(doc, [*datos, ('Duración', f"{b['horas']} horas"), ('Nivel', cert['nivel'])], (4.2, 12.4), cabecera=False)
    if b.get('unidades'):
        doc.add_heading('Unidades formativas', 1)
        _tabla_bloques(doc, b['unidades'])
        doc.add_paragraph('Los criterios de evaluación y los contenidos de este módulo están en el documento de cada unidad formativa.')
    _bloque(doc, b, 1)
    doc.save(ruta)


def crear_indice(cert, veredicto, ruta):
    """Resumen del certificado y resultado de la revisión."""
    doc = _nuevo(f"{cert['codigo']} · {cert['nombre']}", f"{cert['codigo']} · Fuente: BOE, {cert['boe_id']}")
    _tabla(doc, [('Familia profesional', cert['familia']), ('Área profesional', cert['area']), ('Nivel', cert['nivel']),
                 ('Duración total', f"{cert['horas']} horas"), ('Norma', cert['norma']), ('Texto oficial', cert['url'])],
           (4.2, 12.4), cabecera=False)
    doc.add_heading('Módulos y unidades formativas', 1)
    _tabla_bloques(doc, [b for m in cert['modulos'] for b in [m, *m['unidades']]])
    doc.add_heading('Revisión', 1)
    doc.add_paragraph(f"Comprobado el {date.today():%d/%m/%Y} con el BOE{'' if 'boe.es' in veredicto['fuente'] else ' y con la ficha oficial'}: {veredicto['fuente']}")
    for titulo, lineas in (('Comprobado', veredicto['comprobado']), ('Correcciones aplicadas', veredicto['aplicadas']),
                           ('Avisos', veredicto['avisos'])):
        if lineas:
            doc.add_heading(titulo, 2)
            for x in lineas:
                _punto(doc, x, 1)
    doc.save(ruta)
