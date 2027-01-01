"""Acceso al BOE: índice código -> decreto y lectura literal de un certificado."""
import concurrent.futures as cf
import functools
import html
import json
import re
from pathlib import Path

import requests

DATOS = Path(__file__).parent / 'datos'
CACHE = DATOS / 'boe'
INDICE = DATOS / 'indice.json'
AGENTE = {'User-Agent': 'Mozilla/5.0'}


class NoDisponible(Exception):
    pass


@functools.lru_cache(maxsize=4)
def documento(boe_id):
    """XML de una disposición, con caché en disco."""
    f = CACHE / f'{boe_id}.xml'
    if not f.exists():
        r = requests.get('https://www.boe.es/diario_boe/xml.php', params={'id': boe_id}, headers=AGENTE, timeout=30)
        r.raise_for_status()
        if b'<documento' not in r.content[:300]:
            raise NoDisponible(f'El BOE no devuelve {boe_id}')
        CACHE.mkdir(parents=True, exist_ok=True)
        f.write_bytes(r.content)
    return f.read_text(encoding='utf-8')


def limpiar(t):
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', '', t))).strip()


def titulo(xml):
    return limpiar(re.search(r'<titulo>(.*?)</titulo>', xml, re.S)[1])


def parrafos(xml, con_tablas=False):
    """Lista de (clase, texto) del cuerpo de la disposición."""
    cuerpo = xml[xml.find('<texto>'):]
    if not con_tablas:
        cuerpo = re.sub(r'<table.*?</table>', '', cuerpo, flags=re.S)
    ps = re.findall(r'<p(?: class="([^"]*)")?[^>]*>(.*?)</p>', cuerpo, re.S)
    return [(c, t) for c, t in ((c, limpiar(t)) for c, t in ps) if t]


COD = re.compile(r'^C[óo]digo\s*:?\s*([A-Z]{4})\s?(\d{4})\b')


def crear_indice():
    ids = set()
    for frase in ('certificados de profesionalidad', 'certificado de profesionalidad'):
        r = requests.get('https://www.boe.es/buscar/boe.php', headers=AGENTE, timeout=40, params={
            'campo[0]': 'ORIS', 'dato[0][1]': 1, 'operador[0]': 'and', 'campo[1]': 'TITULOS', 'dato[1]': frase,
            'operador[1]': 'and', 'page_hits': 500, 'sort_field[0]': 'FPU', 'sort_order[0]': 'asc', 'accion': 'Buscar'})
        r.raise_for_status()
        ids |= set(re.findall(r'BOE-A-\d{4}-\d+', r.text))
    ids = sorted(i for i in ids if int(i.split('-')[2]) >= 2008)
    if len(ids) < 100:
        raise NoDisponible('El buscador del BOE ha devuelto muy pocos decretos; puede haber cambiado su formato.')
    with cf.ThreadPoolExecutor(4) as e:
        xmls = dict(zip(ids, e.map(documento, ids)))
    indice = {}
    for i, x in xmls.items():
        for _, t in parrafos(x):
            if m := COD.match(t):
                indice.setdefault(m[1] + m[2], [])
                if i not in indice[m[1] + m[2]]:
                    indice[m[1] + m[2]].append(i)
    INDICE.write_text(json.dumps(indice, indent=1), encoding='utf-8')
    return indice


def buscar(codigo):
    indice = json.loads(INDICE.read_text(encoding='utf-8')) if INDICE.exists() else crear_indice()
    if codigo not in indice:
        raise NoDisponible(f'{codigo} no aparece como texto en el BOE. Suele ser un decreto publicado como imágenes '
                           '(varios de 2008-2009 y 2013-2014); esa vía no está programada todavía.')
    return max(indice[codigo], key=lambda i: tuple(map(int, i.split('-')[2:])))


def anexo(ps, codigo):
    """Recorta los párrafos del anexo de un certificado."""
    ident = [i for i, (_, t) in enumerate(ps) if re.search(r'IDENTIFICACI[ÓO]N DEL CERTIFICADO', t, re.I)]
    pos = next(i for i, (_, t) in enumerate(ps) if (m := COD.match(t)) and m[1] + m[2] == codigo)
    ini = max((i for i in ident if i <= pos), default=0)
    fin = min((i for i in ident if i > pos), default=len(ps))
    return ps[ini:fin]


def formacion(ps):
    """Apartado III (formación), sin las prescripciones de los formadores."""
    ini = next(i for i, (_, t) in enumerate(ps) if re.search(r'FORMACI[ÓO]N DEL CERTIFICADO', t, re.I) and len(t) < 90)
    fin = next((i for i in range(ini, len(ps)) if re.search(r'PRESCRIPCIONES DE L', ps[i][1], re.I) and len(ps[i][1]) < 90), len(ps))
    return ps[ini + 1:fin]


# Viñetas: guiones (nivel 1) y cualquier otro símbolo inicial (nivel 2).
GUION = r'[-–−—‐‑‒]'
VINETA = r'(?:[^\w\s«"“‘\'(¿¡]\s*|o\s+(?=[A-ZÁÉÍÓÚÑ]))'


def _nivel(clase, t):
    if m := re.match(r'cn(\d)$', clase or ''):
        return int(m[1]) - 1
    if m := re.match(r'(\d+(?:\.\d+)*)[.\s)-]', t):
        return m[1].count('.')
    return 1 if re.match(GUION, t) else 2 if re.match(VINETA, t) else 0


def _campo(b, estado, t):
    """Denominación, código y duración de un módulo o unidad. Devuelve el nuevo estado."""
    if m := re.match(r'Denominaci[óo]n\s*:?\s*(.*)', t, re.I):
        b['nombre'] = m[1]
        return 'nombre'
    if m := re.match(r'C[óo]digo\s*:?\s*([A-Z]{0,2}\s?\d{3,4}(?:\s?_\s?\d)?)', t, re.I):
        # Se copia tal cual, también si el BOE lo trae con errata: lo corrige el revisor.
        b['codigo'] = m[1].replace(' ', '')
        return 'datos'
    if m := re.match(r'Duraci[óo]n(?: total| horas)?\s*:?\s*(\d+)', t, re.I):
        b['horas'] = int(m[1])
        return 'datos'
    if estado == 'nombre' and not re.match(r'(Nivel|Asociad|Referente)', t):
        b['nombre'] += ' ' + t
        return 'nombre'
    return 'datos' if estado == 'nombre' else estado


def _bloque(nombre=''):
    return {'codigo': '', 'nombre': nombre, 'horas': None, 'capacidades': [], 'contenidos': []}


def leer_certificado(codigo):
    boe_id = buscar(codigo)
    xml = documento(boe_id)
    todos = parrafos(xml)
    ps = anexo(todos, codigo)
    antes = todos[:next(i for i, p in enumerate(todos) if p is ps[0])]
    num = next((m[1] for _, t in reversed(antes[-6:]) if (m := re.match(r'ANEXO\s+([IVXL]+)', t, re.I))), '')
    cert = {'codigo': codigo, 'nombre': '', 'familia': '', 'area': '', 'nivel': '', 'horas': None, 'anexo': num, 'boe_id': boe_id,
            'norma': titulo(xml), 'url': f'https://www.boe.es/buscar/doc.php?id={boe_id}', 'modulos': []}
    etiquetas = {'nombre': r'Denominaci[óo]n', 'familia': r'Familia profesional', 'area': r'[ÁA]rea profesional',
                 'nivel': r'Nivel de cualificaci[óo]n profesional', 'horas': r'Duraci[óo]n de la formaci[óo]n asociada'}
    for _, t in ps:
        for k, e in etiquetas.items():
            if not cert[k] and (m := re.match(e + r'\s*:?\s*(.+)', t, re.I)):
                cert[k] = m[1].rstrip('. ')
    cert['horas'] = int(m[0]) if (m := re.search(r'\d+', str(cert['horas'] or ''))) else None

    modulo = b = None
    estado = ''
    for clase, t in formacion(ps):
        junto = t.replace(' ', '').lower()
        if re.match(r'M[ÓO]DULOS?( FORMATIVO)?( DE)? PR[ÁA]CTICAS', t, re.I):
            modulo = b = {**_bloque(t), 'unidades': []}
            cert['modulos'].append(modulo)
            estado = 'datos'
        elif re.match(r'M[ÓO]DULO FORMATIVO\s*(N\.?º\s*)?\d*\s*[.:]?$', t, re.I):
            modulo = b = {**_bloque(), 'unidades': []}
            cert['modulos'].append(modulo)
            estado = 'datos'
        elif modulo and re.match(r'UNIDAD FORMATIVA\s*(N\.?º\s*)?\d*\s*[.:]?$', t, re.I):
            b = _bloque()
            modulo['unidades'].append(b)
            estado = 'datos'
        elif b is None:
            continue
        elif junto.startswith('capacidadesycriterios') and len(t) < 60:
            estado = 'capacidades'
        elif estado == 'contenidos' and b['contenidos'] and re.match(r'contenidos\.?$', junto):
            b['contenidos'].append({'nivel': _nivel(clase, t), 'texto': re.sub('^' + VINETA, '', t)})  # es un punto del programa, no el rótulo (UF0319)
        elif re.match(r'(\d\.?)?contenidos?(te[óo]ric|pr[áa]ctic|b[áa]sic|formativ|[.:]?$)', junto) and len(t) < 60:
            estado = 'contenidos'
        elif re.match(r'(Orientaciones (metod|pedag)|Criterios de acceso)', t, re.I):
            estado = 'fin'
        elif estado == 'capacidades' or (estado in ('nombre', 'datos') and re.match(r'C\s?1\s*[:.]', t)):
            estado = 'capacidades'
            if m := re.match(r'(C\s?\d+)\s*[:.\s-]\s*(.*)', t):
                b['capacidades'].append({'codigo': m[1].replace(' ', ''), 'texto': m[2], 'criterios': []})
            elif (m := re.match(r'\W*(CE\s?\d+\s?[.,]\s?\d+)\.?\s*:?\s*(.*)', t)) and b['capacidades']:
                b['capacidades'][-1]['criterios'].append({'codigo': m[1].replace(' ', '').replace(',', '.'), 'texto': m[2], 'detalle': []})
            elif b['capacidades'] and b['capacidades'][-1]['criterios']:
                b['capacidades'][-1]['criterios'][-1]['detalle'].append(t)
            elif b['capacidades']:
                b['capacidades'][-1]['texto'] += ' ' + t
        elif estado == 'contenidos':
            b['contenidos'].append({'nivel': _nivel(clase, t), 'texto': re.sub('^' + VINETA, '', t)})
        elif estado != 'fin':
            estado = _campo(b, estado, t)
    for x in (y for m in cert['modulos'] for y in [m, *m['unidades']]):
        x['nombre'] = x['nombre'].strip(' .')
        if x['codigo'] == 'UF0348':  # errata del decreto de 2009, corregida por el Real Decreto 645/2011
            x['nombre'] = x['nombre'].replace('DATOS RELACIONES', 'DATOS RELACIONALES')
    return cert
