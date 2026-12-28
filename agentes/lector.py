"""Lee el manual en Word, ya corregido por el docente, para hacer las diapositivas con lo que dice el documento."""
import difflib
import hashlib
import re

from docx import Document
from docx.oxml.ns import qn

NUMERO = re.compile(r'^\s*\d+(?:\.\d+)*[.)]\s+')
DUDA = re.compile(r'^(?:Posible error, no se ha cambiado|Puede ser inventado|Puede estar fuera del tema): «(.+?)»(?:\.| Motivo:)', re.S)
# Los avisos del diccionario no cuentan: son palabras sueltas que pueden ser correctas y quitarlas dejaría frases cojas.
DEL_EDITOR = ('Revisar este apartado.', 'Revisar el programa oficial de este tema.')
PARA_ID, HECHO = ('{http://schemas.microsoft.com/office/word/2010/wordml}paraId', '{http://schemas.microsoft.com/office/word/2012/wordml}done')


def huella(ruta):
    return hashlib.sha256(ruta.read_bytes()).hexdigest()


def _texto(p):
    """Texto del párrafo como se ve al aceptar los cambios: con lo insertado y sin lo tachado."""
    borrado = {t for d in p.iter(qn('w:del'), qn('w:moveFrom')) for t in d.iter()}
    trozos = []
    for t in p.iter(qn('w:t'), qn('w:tab'), qn('w:br')):
        if t in borrado or t.getparent().tag != qn('w:r'):
            continue
        trozos.append(t.text or '' if t.tag == qn('w:t') else '\n' if t.tag == qn('w:br') else ' ')
    return ''.join(trozos).strip()


def _resueltos(doc):
    """Identificadores de los comentarios que el docente ha marcado como resueltos en Word."""
    hechos = set()
    for r in doc.part.rels.values():
        if not r.is_external and str(r.target_part.partname).endswith('commentsExtended.xml'):
            hechos = {m[1] for x in re.findall(rb'<w15:commentEx [^>]*>', r.target_part.blob) if b'w15:done="1"' in x and (m := re.search(r'w15:paraId="(\w+)"', x.decode()))}
    return {c.comment_id for c in doc.comments if any(p._p.get(PARA_ID) in hechos for p in c.paragraphs)}


def _parrafos(doc):
    """(estilo, texto, sombreado, es de lista, identificadores de comentario) de cada párrafo; las filas de una tabla cuentan como lista."""
    nombres = {s.style_id: s.name.lower() for s in doc.styles}
    for el in doc.element.body:
        if el.tag == qn('w:tbl'):
            for fila in el.iter(qn('w:tr')):
                celdas = [' '.join(filter(None, (_texto(p) for p in c.iter(qn('w:p'))))) for c in fila.iter(qn('w:tc'))]
                yield 'tabla', ' | '.join(celdas), '', True, []
        elif el.tag == qn('w:p'):
            pr = el.find(qn('w:pPr'))
            de = lambda q: pr.find(qn(q)) if pr is not None else None
            estilo = nombres.get(de('w:pStyle').get(qn('w:val')), '') if de('w:pStyle') is not None else ''
            color = de('w:shd').get(qn('w:fill')) if de('w:shd') is not None else ''
            texto = _texto(el)
            lista = 'list' in estilo or de('w:numPr') is not None or bool(re.match(r'\d+\. ', texto))
            yield estilo, texto, color, lista, [int(c.get(qn('w:id'))) for c in el.iter(qn('w:commentRangeStart'))]


def _frases(tema):
    bloques = [b for s in tema['subtemas'] for g in (s['textos']['entrada'], *s['textos']['puntos']) for b in g]
    return [f for b in bloques for t in (b['texto'], *b['elementos']) for f in re.split(r'(?<=[.!?])\s+|\n+', t) if len(f.split()) >= 5]


def anadidas(tema, originales):
    """Frases del Word que no se parecen a ninguna de las que escribió el Editor: las ha añadido el docente."""
    suyas = {f for t in originales for f in _frases(t)}
    return [f for f in dict.fromkeys(_frases(tema)) if f not in suyas and not difflib.get_close_matches(f, suyas, 1, 0.6)]


def leer(ruta):
    """(temas, avisos). Cada tema: {titulo, introduccion, subtemas, revision}, como los del borrador del Editor."""
    doc = Document(ruta)
    resueltos = _resueltos(doc)
    comentarios = {c.comment_id: c.text for c in doc.comments if c.comment_id not in resueltos}
    temas, tema, s, bloques, modo, ultimo = [], None, None, None, '', None
    for estilo, texto, color, lista, ids in _parrafos(doc):
        if not texto:
            continue
        if estilo in ('heading 1', 'heading 2', 'heading 3'):
            titulo, ultimo = NUMERO.sub('', texto), None
            if estilo == 'heading 1':
                if titulo.lower() in ('solucionario', 'orientaciones para el docente'):
                    break
                tema, s, bloques, modo = {'titulo': titulo, 'introduccion': {'bloques': []}, 'subtemas': [], 'revision': {'dudas': []}}, None, None, ''
                temas.append(tema)
            elif tema is None:
                continue
            elif estilo == 'heading 2' and titulo.lower() == 'introducción' and not tema['subtemas']:
                bloques, modo = tema['introduccion']['bloques'], 'texto'
            elif estilo == 'heading 2':
                s = {'titulo': '' if titulo == 'Desarrollo del tema' else titulo, 'puntos': [], 'textos': {'entrada': [], 'puntos': []}, 'ejemplo': [], 'ejercicios': [], 'preguntas': []}
                tema['subtemas'].append(s)
                bloques, modo = s['textos']['entrada'], 'texto'
            elif s is not None and titulo.lower() in ('ejercicios prácticos', 'actividad propuesta', 'actividades propuestas', 'preguntas de reflexión'):
                modo = 'preguntas' if titulo.lower().startswith('p') else 'ejercicios'
            elif s is not None:
                s['puntos'].append(titulo)
                s['textos']['puntos'].append([])
                bloques, modo = s['textos']['puntos'][-1], 'texto'
            continue
        if tema is None or not modo or texto in DEL_EDITOR or texto.startswith('Fuentes: '):
            continue
        for i in ids:
            if (m := DUDA.match(comentarios.get(i, ''))) and m[1] in texto:  # si ya no está la frase, el docente la ha corregido
                tema['revision']['dudas'].append({'antes': m[1]})
        if modo == 'preguntas':
            s['preguntas'].append(NUMERO.sub('', texto))
        elif modo == 'ejercicios':
            if m := re.match(r'(Ejercicio|Actividad) \d+\.\s*(.+)', texto):
                s['ejercicios'].append({'titulo': m[2], 'situacion': '', **({'tipo': 'propuesta'} if m[1] == 'Actividad' else {})})
                ultimo = 'situacion'
            elif texto in ('Datos', 'Qué hay que hacer'):
                ultimo = None
            elif ultimo and s['ejercicios']:
                e = s['ejercicios'][-1]
                e['situacion'] = f"{e['situacion']} {texto}".strip()
        elif texto in ('Ejemplo', 'Importante') and color:
            ultimo = {'tipo': texto.lower(), 'texto': '', 'elementos': [], 'color': color}
            (s['ejemplo'] if texto == 'Ejemplo' and s else bloques).append(ultimo)
        elif isinstance(ultimo, dict) and ultimo.get('color') and color == ultimo['color']:
            ultimo['texto'] = f"{ultimo['texto']}\n{texto}".strip()
        elif lista:
            if not isinstance(ultimo, dict) or ultimo.get('color'):
                ultimo = {'tipo': 'lista', 'texto': '', 'elementos': []}
                bloques.append(ultimo)
            ultimo['tipo'] = 'lista'
            ultimo['elementos'].append(texto if estilo == 'tabla' else NUMERO.sub('', texto))
        else:
            ultimo = {'tipo': 'parrafo', 'texto': texto, 'elementos': []}
            bloques.append(ultimo)
    for t in temas:
        for b in [b for x in t['subtemas'] for g in (x['textos']['entrada'], *x['textos']['puntos'], x['ejemplo']) for b in g] + t['introduccion']['bloques']:
            b.pop('color', None)
    avisos = []
    for n, t in enumerate(temas, 1):
        if not t['subtemas']:
            avisos.append(f'el tema {n} no tiene apartados con estilo «Título 2»')
        avisos += [f'el apartado {n}.{k} está vacío' for k, x in enumerate(t['subtemas'], 1) if not any((x['textos']['entrada'], *x['textos']['puntos']))]
    return temas, avisos
