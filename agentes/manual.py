"""Formato del manual: títulos sombreados, recuadros de ejemplo y aviso, y comentarios de revisión."""
import re

from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

import documento
import fuentes

BLANCO = RGBColor(255, 255, 255)
NADA = re.compile(r'(?!)')


def _sombra(ppr, color, borde=None):
    """Sombreado y, si se pide, línea de color a la izquierda. El orden pBdr-shd lo exige Word."""
    for viejo in ppr.findall(qn('w:pBdr')) + ppr.findall(qn('w:shd')):
        ppr.remove(viejo)
    nuevos = []
    if borde:
        b, i = OxmlElement('w:pBdr'), OxmlElement('w:left')
        for k, v in (('val', 'single'), ('sz', '24'), ('space', '6'), ('color', borde)):
            i.set(qn(f'w:{k}'), v)
        b.append(i)
        nuevos.append(b)
    s = OxmlElement('w:shd')
    s.set(qn('w:val'), 'clear')
    s.set(qn('w:fill'), color)
    nuevos.append(s)
    siguientes = [qn(f'w:{t}') for t in ('tabs', 'spacing', 'ind', 'contextualSpacing', 'jc', 'outlineLvl', 'rPr')]
    pos = next((k for k, e in enumerate(ppr) if e.tag in siguientes), len(ppr))
    for k, e in enumerate(nuevos):
        ppr.insert(pos + k, e)


class Manual:
    def __init__(self, cert, modulo, b, temas, ruta):
        self.ruta, self.comentarios, self.cambios = ruta, 0, []
        self.doc = doc = documento._nuevo(f"{b['codigo']} - {b['nombre']}", f"{cert['codigo']} · {b['codigo']} · Borrador generado con IA, pendiente de revisión docente")
        for estilo, tam, color, fondo, borde in (('Heading 1', 16, BLANCO, '0F2942', None), ('Heading 2', 13, documento.AZUL, 'D9E4EF', '0F2942'),
                                                 ('Heading 3', 11.5, documento.AZUL, 'F1F5F9', None)):
            e = doc.styles[estilo]
            e.font.size, e.font.color.rgb = Pt(tam), color
            e.paragraph_format.space_before, e.paragraph_format.space_after = Pt(14), Pt(6)
            _sombra(e.element.get_or_add_pPr(), fondo, borde)
        doc.styles['Normal'].paragraph_format.space_after = Pt(6)
        datos = [('Certificado', f"{cert['codigo']} {cert['nombre']}")]
        if b is not modulo:
            datos.append(('Módulo', f"{modulo['codigo']} {modulo['nombre']}"))
        documento._tabla(doc, [*datos, ('Duración', f"{b['horas']} horas")], (4.2, 12.4), cabecera=False)
        doc.add_paragraph().paragraph_format.space_after = Pt(0)
        aviso = doc.add_paragraph()
        aviso.add_run('Aviso para el docente. ').bold = True
        aviso.add_run('Este manual es un borrador generado con inteligencia artificial y puede contener errores. Antes de publicarlo, revisa los contenidos, '
                      'los ejercicios y sus soluciones, que están al final del documento. Los comentarios al margen señalan lo que conviene comprobar.')
        aviso.paragraph_format.left_indent = aviso.paragraph_format.right_indent = Cm(0.5)
        aviso.paragraph_format.space_after = Pt(12)
        _sombra(aviso._p.get_or_add_pPr(), 'FFF4DC', 'D99A00')
        p = doc.add_paragraph()
        p.add_run('Temas').bold = True
        for n, t in enumerate(temas, 1):
            doc.add_paragraph(self._titulo(n, t['titulo'])).paragraph_format.left_indent = Cm(0.7)

    @staticmethod
    def _titulo(n, t):
        return f"{n}. " + re.sub(r'^\d+(\.\d+)*[.\s)-]+', '', t)

    def _parrafo(self, texto, dudoso, estilo=None):
        p = self.doc.add_paragraph(style=estilo)
        r = p.add_run(texto)
        for c in self.cambios:
            if c['despues'] in texto:
                self.comentarios += 1
                self.doc.add_comment(r, text=f"Corregido en la revisión final. Motivo: {c['motivo']} Antes decía: «{c['antes']}»", author='Editor', initials='Ed')
        for c in getattr(self, 'dudas', []):
            if c['antes'] in texto:
                self.comentarios += 1
                if c.get('clase'):
                    que = 'Puede ser inventado' if c['clase'] == 'inventado' else 'Puede estar fuera del tema'
                    self.doc.add_comment(r, text=f"{que}: «{c['antes']}». {c['motivo']}", author='Editor', initials='Ed')
                    continue
                self.doc.add_comment(r, text=f"Posible error, no se ha cambiado: «{c['antes']}». Motivo: {c['motivo']} Se propuso: «{c['despues']}»", author='Editor', initials='Ed')
        if fuentes.NORMA.search(texto):
            self.comentarios += 1
            self.doc.add_comment(r, text='Cita una norma: comprobar que dice exactamente esto.', author='Editor', initials='Ed')
        elif m := dudoso.search(texto):
            self.comentarios += 1
            self.doc.add_comment(r, text=f'Comprobar este dato antes de usarlo: «{m[0]}».', author='Editor', initials='Ed')
        return p

    def _pasos(self, elementos, dudoso):
        for i, e in enumerate(elementos, 1):
            p = self._parrafo(f"{i}. {re.sub(r'^(paso )?[0-9]+[.):-]+ *', '', e, flags=re.I)}", dudoso)
            p.paragraph_format.left_indent, p.paragraph_format.first_line_indent = Cm(1.2), Cm(-0.6)
            p.paragraph_format.space_after = Pt(3)

    def _bloques(self, bloques, dudoso):
        for b in bloques:
            if b['tipo'] in ('ejemplo', 'importante'):
                fondo, borde, rotulo = ('EAF5EE', '2E8B57', 'Ejemplo') if b['tipo'] == 'ejemplo' else ('FFF4DC', 'D99A00', 'Importante')
                texto = re.sub(rf'^{rotulo}\s*:\s*', '', b['texto'], flags=re.I)
                # Las cifras de un ejemplo son ficticias: ahí no se marcan.
                texto = ' '.join([texto, *b['elementos']])
                trozos = [x for x in re.split(r'\n+|\s+(?=\d\. [A-ZÁÉÍÓÚ])' if re.search(r'(?:^|\s)1\. [A-ZÁÉÍÓÚ]', texto) else r'\n+', texto) if x.strip()]
                parrafos = [self._parrafo(x.strip(), NADA if b['tipo'] == 'ejemplo' else dudoso) for x in trozos]
                p = parrafos[-1]
                rot = parrafos[0].insert_paragraph_before()
                rot.add_run(rotulo).bold = True
                rot.paragraph_format.space_after, rot.paragraph_format.keep_with_next = Pt(0), True
                for x in (rot, *parrafos):
                    x.paragraph_format.space_after = Pt(0 if x is rot else 3)
                    x.paragraph_format.left_indent = x.paragraph_format.right_indent = Cm(0.5)
                    _sombra(x._p.get_or_add_pPr(), fondo, borde)
                p.paragraph_format.space_after = Pt(10)
                continue
            if b['texto']:
                self._parrafo(b['texto'], dudoso)
            if b['tipo'] == 'pasos' or re.search(r'\bpasos\b', b['texto'][-60:], re.I):
                self._pasos(b['elementos'], dudoso)
            else:
                for e in b['elementos']:
                    self._parrafo(re.sub(r'^[-•*]\s*', '', e), dudoso, 'List Bullet').paragraph_format.space_after = Pt(3)

    def _avisar(self, pegas):
        if pegas:
            self.comentarios += 1
            r = self.doc.add_paragraph().add_run('Revisar este apartado.')
            self.doc.add_comment(r, text='El editor lo rechazó dos veces: ' + '; '.join(pegas), author='Editor', initials='Ed')

    def anadir_tema(self, n, titulo, tema, dudoso):
        self.doc.add_heading(self._titulo(n, titulo), 1).paragraph_format.page_break_before = True
        self.cambios, self.dudas = (tema.get('revision', {}).get(q, []) for q in ('cambios', 'dudas'))
        self.doc.add_heading('Introducción', 2)
        if faltan := [x for x in [*tema.get('contenidos', []), *tema.get('criterios', [])] if x['estado'] != 'cubierto'] or tema.get('sin_comprobar'):
            self.comentarios += 1
            r = self.doc.add_paragraph().add_run('Revisar el programa oficial de este tema.')
            self.doc.add_comment(r, text='Del programa oficial falta o está incompleto: ' + ' / '.join(x if isinstance(x, str) else f"{x['codigo']} {x['criterio']} ({x['estado']}: {x['que_falta']})" for x in faltan), author='Editor', initials='Ed')
        self._avisar(tema['introduccion']['pegas'])
        self._bloques(tema['introduccion']['bloques'], dudoso)
        for k, s in enumerate(tema['subtemas'], 1):
            self.doc.add_heading(f"{n}.{k}. {s['titulo'] or 'Desarrollo del tema'}", 2)
            self._avisar(s['pegas'])
            self._bloques(s['textos']['entrada'], dudoso)
            for p, bloques in zip(s['puntos'], s['textos']['puntos']):
                self.doc.add_heading(p, 3)
                self._bloques(bloques, dudoso)
            self._bloques(s['ejemplo'], dudoso)
            if s['citas']:
                self.doc.add_paragraph().add_run('Fuentes: ' + '; '.join(s['citas']) + '.').italic = True
            self._ejercicios(s['ejercicios'])
            self.doc.add_heading('Preguntas de reflexión', 3)
            self._pasos(s['preguntas'], NADA)

    def _ejercicios(self, lista):
        self.doc.add_heading('Ejercicios prácticos', 3)
        for k, e in enumerate(lista, 1):
            p = self.doc.add_paragraph()
            p.add_run(f"Ejercicio {k}. {re.sub(r'^(ejercicio )?[0-9]+[.:) -]+ *', '', e['titulo'], flags=re.I)}").bold = True
            p.paragraph_format.keep_with_next = True
            self._parrafo(e['situacion'], NADA)
            self.doc.add_paragraph().add_run('Datos').bold = True
            if e.get('original'):
                documento._tabla(self.doc, [('N.º', 'Documento original', 'Dato grabado'), *((str(n), a, b) for n, (a, b) in enumerate(zip(e['original'], e['datos']), 1))], (1.2, 7.7, 7.7))
                self.doc.add_paragraph().paragraph_format.space_after = Pt(0)
            elif e['tipo'] != 'caso':
                self._pasos(e['datos'], NADA)
            else:
                for x in e['datos']:
                    self._parrafo(re.sub(r'^[-•*]\s*', '', x), NADA, 'List Bullet').paragraph_format.space_after = Pt(3)
            self.doc.add_paragraph().add_run('Qué hay que hacer').bold = True
            self._pasos(e['tareas'], NADA)

    def anadir_solucionario(self, temas, hechos):
        """Al final del mismo documento: datos corregidos y respuesta de cada ejercicio."""
        self.cambios, self.dudas = [], []
        self.doc.add_heading('Solucionario', 1).paragraph_format.page_break_before = True
        for n, t in enumerate(temas, 1):
            for k, s in enumerate(hechos.get(str(n - 1), {}).get('subtemas', []), 1):
                self.doc.add_heading(f"{n}.{k}. {s['titulo'] or t['titulo']}", 2)
                for i, e in enumerate(s['ejercicios'], 1):
                    self.doc.add_heading(f"Ejercicio {i}. {e['titulo']}", 3)
                    if e.get('errores'):
                        documento._tabla(self.doc, [('Línea', 'Con error', 'Correcto', 'Error'), *((str(x['linea']), x['mal'], x['bien'], x['tipo']) for x in e['errores'])], (1.4, 5.8, 5.8, 3.6))
                        self.doc.add_paragraph().paragraph_format.space_after = Pt(0)
                    self._pasos(e['solucion'], NADA)

    def guardar(self):
        self.doc.save(self.ruta)
