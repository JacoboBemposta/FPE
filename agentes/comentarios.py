"""Comentarios de PowerPoint. La librería no los crea, así que se escriben sus piezas a mano."""
import time
from xml.sax.saxutils import escape

from pptx.opc.package import Part
from pptx.opc.packuri import PackURI

TIPO = 'application/vnd.openxmlformats-officedocument.presentationml.'
RELACION = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/'
P = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>\n<p:{0} xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">{1}</p:{0}>'


def poner(prs, por_diapositiva, autor='Revisor', iniciales='R'):
    """`por_diapositiva`: [(diapositiva, [texto, ...])]. Devuelve cuántos ha puesto."""
    n, fecha = 0, time.strftime('%Y-%m-%dT%H:%M:%S.000')
    for k, (s, lista) in enumerate((x for x in por_diapositiva if x[1]), 1):
        cuerpo = ''
        for i, t in enumerate(lista):
            n += 1
            cuerpo += f'<p:cm authorId="0" dt="{fecha}" idx="{n}"><p:pos x="{40 + 260 * i}" y="20"/><p:text>{escape(t)}</p:text></p:cm>'
        parte = Part(PackURI(f'/ppt/comments/comment{k}.xml'), TIPO + 'comments+xml', prs.part.package, P.format('cmLst', cuerpo).encode('utf-8'))
        s.part.relate_to(parte, RELACION + 'comments')
    if n:
        autores = f'<p:cmAuthor id="0" name="{escape(autor)}" initials="{escape(iniciales)}" lastIdx="{n}" clrIdx="0"/>'
        prs.part.relate_to(Part(PackURI('/ppt/commentAuthors.xml'), TIPO + 'commentAuthors+xml', prs.part.package, P.format('cmAuthorLst', autores).encode('utf-8')), RELACION + 'commentAuthors')
    return n
