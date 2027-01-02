"""Revisor: contrasta lo extraído con fuentes oficiales y devuelve un veredicto al director."""
import difflib
import io
import json
import re
import unicodedata
import zipfile

import docx
import pypdf
import requests

import boe
import editor
import modelo

FICHA = 'https://web.lanbide.eus/descargas/egailancas/certificados/ficha/{}_FIR.pdf'

# Normas generales que modifican decenas de decretos a la vez. Leídas enteras el 25/12/2026.
LEIDAS = {
    'BOE-A-2013-3092': 'Cambia tutores de teleformación, contratos, centros, requisitos de acceso y experiencia de los '
                       'formadores, y suprime el punto «Formación a distancia» de las orientaciones metodológicas.',
    'BOE-A-2010-20148': 'Cambia los requisitos y criterios de acceso de los alumnos y un título en las prescripciones de los formadores.',
}
# Cambios leídos para un solo certificado: en los demás, la misma norma puede cambiar otra cosa.
LEIDAS_EN = {
    ('ADGD0208', 'BOE-A-2011-9930'): 'Sustituye la UF0348 por la del anexo V (ADGG0308). Comparadas línea a línea el 31/12/2026: mismas horas, '
                                     'capacidades, criterios y contenidos; solo corrige el título («relacionales», no «relaciones»). El resto son '
                                     'horas a distancia y formadores.',
    ('ADGG0108', 'BOE-A-2011-9930'): 'Leído el 02/01/2027: sustituye las unidades de competencia UC0983_3, UC0984_3 y UC0985_2 (perfil profesional), la '
                                     'tabla de formadores y los espacios. No toca los módulos formativos: ni horas, ni capacidades, criterios o contenidos.',
}


def _norm(t):
    t = unicodedata.normalize('NFD', t.lower())
    return re.sub(r'[^a-z0-9]+', ' ', ''.join(c for c in t if not unicodedata.combining(c))).strip()


def _parecido(a, b):
    return difflib.SequenceMatcher(None, _norm(a), _norm(b)).ratio()


def _clave(codigo):
    """Los módulos de prácticas aparecen a veces como MP0078 y a veces como MP0078_3."""
    return codigo.split('_')[0]


def leer_ficha(codigo):
    f = boe.DATOS / 'fichas' / f'{codigo}.pdf'
    if not f.exists():
        r = requests.get(FICHA.format(codigo), headers=boe.AGENTE, timeout=30)
        if not r.ok or not r.content.startswith(b'%PDF'):
            return None
        f.parent.mkdir(parents=True, exist_ok=True)
        f.write_bytes(r.content)
    texto = ' '.join(p.extract_text() for p in pypdf.PdfReader(io.BytesIO(f.read_bytes())).pages)
    texto = re.sub(r'\s+', ' ', texto)
    entradas = {}
    marca = r'(?:MF\s?\d{4}\s?_\s?\d|UF\s?\d{4}|MP\s?\d{4}(?:_\d)?)'
    for m in re.finditer(rf'({marca})\s*:?\s*((?:(?!{marca}).)+?)\s+(\d{{2,3}})(?=\s|$)', texto):
        if 'ompetencia docente' in m[2]:  # tabla de formadores, no de módulos
            continue
        entradas.setdefault(_clave(m[1].replace(' ', '')), {'codigo': m[1].replace(' ', ''), 'nombre': m[2], 'horas': int(m[3])})
    total = re.search(r'Duraci[óo]n total del certificado de profesionalidad\s*(\d{2,4})', texto, re.I)
    return {'entradas': entradas, 'total': int(total[1]) if total else None}


def leer_relacion(cert):
    """Lo mismo que la ficha, sacado de la relación de módulos con que empieza el decreto. Va aparte del programa, así que sirve para contrastarlo."""
    ps = [t for _, t in boe.anexo(boe.parrafos(boe.documento(cert['boe_id']), True), cert['codigo'])]
    ini = next((i for i, t in enumerate(ps) if re.match(r'Relaci[óo]n de m[óo]dulos', t, re.I)), None)
    if ini is None:
        return None
    fin = next((i for i in range(ini, len(ps)) if re.match(r'(II\b|PERFIL PROFESIONAL|Vinculaci[óo]n)', ps[i], re.I)), len(ps))
    entradas, con_unidades, ultimo = {}, set(), None
    for t in ps[ini + 1:fin]:
        if m := re.match(r'\W*((?:MF|UF|MP)\s?\d{4}(?:\s?_\s?\d)?)\W*(.*?)\W*\(?\s*(\d{2,3})\s*h(?:oras)?\W*$', t):
            codigo = m[1].replace(' ', '')
            nombre = re.sub(r'^\W*\(?transversal\)?\W*', '', m[2], flags=re.I)
            entradas.setdefault(_clave(codigo), {'codigo': codigo, 'nombre': nombre, 'horas': int(m[3])})
            if codigo.startswith('UF'):
                con_unidades.add(ultimo)
            else:
                ultimo = _clave(codigo)
    por_modulos = sum(e['horas'] for k, e in entradas.items() if not k.startswith('UF'))
    una_vez = sum(e['horas'] for k, e in entradas.items() if k not in con_unidades)  # las unidades transversales se cursan una sola vez
    return {'entradas': entradas, 'total': una_vez if una_vez == cert['horas'] else por_modulos}


def _bloques(cert):
    return [b for m in cert['modulos'] for b in [m, *m['unidades']]]


def _revisar_extraccion(cert, v):
    """¿Se ha perdido algo del texto del BOE al extraerlo?"""
    if not cert['modulos']:
        v['errores'].append('No se ha extraído ningún módulo.')
        return
    crudo = [t for _, t in boe.formacion(boe.anexo(boe.parrafos(boe.documento(cert['boe_id']), True), cert['codigo']))]
    esperados = sum(bool(re.match(r'\W*CE\s?\d+\s?[.,]\s?\d+', t)) for t in crudo)
    sacados = sum(len(c['criterios']) for b in _bloques(cert) for c in b['capacidades'])
    if esperados != sacados:
        v['errores'].append(f'El BOE tiene {esperados} criterios de evaluación y se han extraído {sacados}.')
    else:
        v['comprobado'].append(f'Los {sacados} criterios de evaluación del BOE se han extraído.')
    for m in cert['modulos']:
        for b in m['unidades'] or [m]:
            if not b['contenidos']:
                v['errores'].append(f"{b['codigo'] or b['nombre']}: sin contenidos.")
            if not b['capacidades'] and not b['codigo'].startswith('MP'):
                v['errores'].append(f"{b['codigo'] or b['nombre']}: sin criterios de evaluación.")


def _contrastar(cert, ficha, donde):
    """Compara códigos, nombres y horas con una fuente. No decide nada: devuelve lo que ha encontrado."""
    v = {'errores': [], 'avisos': [], 'correcciones': [], 'comprobado': []}
    ent = ficha['entradas']
    vistos, bien = set(), 0
    for b in _bloques(cert):
        k = _clave(b['codigo'])
        if k not in ent:
            # Errata de código en el BOE: se busca la entrada de la ficha con el mismo nombre.
            cand = max(ent, key=lambda e: _parecido(ent[e]['nombre'], b['nombre']))
            if _parecido(ent[cand]['nombre'], b['nombre']) >= 0.9 and b['horas'] == ent[cand]['horas']:
                v['correcciones'].append({'bloque': b, 'campo': 'codigo', 'antes': b['codigo'], 'despues': ent[cand]['codigo']})
                vistos.add(cand)
            else:
                v['errores'].append(f"{b['codigo'] or '(sin código)'} {b['nombre'][:60]}: no está en {donde}.")
            continue
        vistos.add(k)
        if b['horas'] is None:
            v['correcciones'].append({'bloque': b, 'campo': 'horas', 'antes': None, 'despues': ent[k]['horas']})
        elif b['horas'] != ent[k]['horas'] and sum(u['horas'] or 0 for u in b.get('unidades', [])) == ent[k]['horas']:
            # Errata de horas en el BOE: la ficha y la suma de sus propias unidades coinciden entre sí.
            v['correcciones'].append({'bloque': b, 'campo': 'horas', 'antes': b['horas'], 'despues': ent[k]['horas']})
        elif b['horas'] != ent[k]['horas']:
            v['errores'].append(f"{b['codigo']}: {b['horas']} h en el BOE y {ent[k]['horas']} h en {donde}.")
        elif not k.startswith('MP') and _parecido(b['nombre'], ent[k]['nombre']) < 0.75:
            v['avisos'].append(f"{b['codigo']}: el nombre difiere. BOE: «{b['nombre']}». Ficha: «{ent[k]['nombre']}».")
        else:
            bien += 1
    for k in set(ent) - vistos:
        v['errores'].append(f"{ent[k]['codigo']} {ent[k]['nombre'][:60]}: está en {donde} y falta en lo extraído.")
    v['comprobado'].append(f'{bien} de {len(_bloques(cert))} módulos y unidades coinciden en código, nombre y horas con {donde}.')
    if cert['horas'] is None and ficha['total']:
        v['correcciones'].append({'bloque': cert, 'campo': 'horas', 'antes': None, 'despues': ficha['total']})
    elif ficha['total'] and ficha['total'] != cert['horas']:
        v['errores'].append(f"Duración total: {cert['horas']} h en el BOE y {ficha['total']} h en {donde}.")
    return v


def _revisar_ficha(cert, v):
    """Manda el BOE: la ficha de Lanbide ayuda a encontrar erratas, pero si no coincide y el decreto cuadra consigo mismo, no bloquea."""
    ficha, relacion = leer_ficha(cert['codigo']), leer_relacion(cert)
    con_ficha = _contrastar(cert, ficha, 'la ficha oficial') if ficha and ficha['entradas'] else None
    if con_ficha and not con_ficha['errores']:
        r = con_ficha
    else:
        r = _contrastar(cert, relacion, 'la relación de módulos del decreto') if relacion and relacion['entradas'] else None
        if con_ficha and r and (r['errores'] or r['correcciones']):
            r = con_ficha
        elif r:
            v['fuente'] = cert['url']
            r['avisos'].insert(0, 'Códigos, nombres y horas contrastados con la relación de módulos del propio decreto, porque la ficha de Lanbide '
                               + ('no coincide: ' + ' '.join(con_ficha['errores'][:4]) if con_ficha else 'no está publicada.'))
        elif con_ficha:
            r = con_ficha
        else:
            v['errores'].append('No hay ficha oficial ni relación de módulos en el decreto con las que contrastar códigos y horas.')
            return
    practicas = [e for e in r['errores'] if re.match(r'M[PF]\d{4}\S* m[óo]dulo de pr[áa]cticas|MP\d{4}|M[PF]\d{4}\S* pr[áa]cticas', e, re.I)]
    r['errores'] = [e for e in r['errores'] if e not in practicas]
    r['avisos'] += practicas  # las prácticas en empresa no llevan manual
    for q, x in r.items():
        v[q] += x


def _revisar_horas(cert, v):
    for m in cert['modulos']:
        suma = sum(u['horas'] or 0 for u in m['unidades'])
        if m['unidades'] and m['horas'] and suma != m['horas']:
            v['avisos'].append(f"{m['codigo']}: el BOE le asigna {m['horas']} h, pero sus unidades suman {suma} h.")


def pasajes(xml, cert):
    """Partes de un decreto posterior que hablan de la norma de este certificado."""
    numero = re.search(r'\d+/\d{4}', cert['norma'])[0]
    secciones, actual = [], []
    for _, t in boe.parrafos(xml):
        if re.match(r'(Disposici[óo]n|Art[íi]culo|ANEXO)\b', t):
            secciones.append(actual)
            actual = []
        actual.append(t)
    secciones.append(actual)
    general = r'Modificaci[óo]n de los reales decretos por los que se establecen certificados'
    utiles = [s for s in secciones[1:] if re.search(general, s[0], re.I)
              or (numero in ' '.join(s) and not s[0].startswith('ANEXO') and not re.search(r'Objeto', s[0]))]
    return [t for s in utiles for t in s]


def _solo_otros_anexos(cert, texto):
    """El texto nombra anexos concretos y ninguno es el de este certificado (ni por número, ni por nombre, ni por código)."""
    romano = r'(?:X{0,3}(?:IX|IV|V?I{0,3}))'
    if not cert['anexo'] or re.search(rf'\b[IVX]+ a [IVX]+\b', texto):
        return False
    grupos = re.findall(rf'anexos?\s+[«"]?({romano}(?:\s*(?:,|y)\s*{romano})*)\b', texto, re.I)
    nombrados = {n for g in grupos for n in re.findall(r'[IVX]+', g.upper())}
    return bool(nombrados) and cert['anexo'] not in nombrados and cert['codigo'] not in texto \
        and _norm(cert['nombre']) not in _norm(texto)


ESQUEMA = {'type': 'object', 'required': ['parrafo', 'explicacion', 'afecta'], 'properties': {
    'parrafo': {'type': 'integer'}, 'explicacion': {'type': 'string'}, 'afecta': {'type': 'string', 'enum': ['si', 'no', 'dudoso']}}}


def _revisar_modificaciones(cert, v):
    """El modelo lee los decretos posteriores y dice si cambian la formación. Si no lo puede demostrar, no se aprueba."""
    xml = boe.documento(cert['boe_id'])
    for ref, cuerpo in re.findall(r'<posterior referencia="([^"]+)"[^>]*>(.*?)</posterior>', xml, re.S):
        resumen = boe.limpiar(cuerpo.replace('</palabra>', ' </palabra>'))
        if leida := LEIDAS_EN.get((cert['codigo'], ref)) or LEIDAS.get(ref):
            v['comprobado'].append(f'{ref} ({resumen}) no cambia los contenidos ni los criterios. {leida}')
            continue
        try:
            texto = pasajes(boe.documento(ref), cert)
        except (boe.NoDisponible, requests.RequestException):
            texto = []
        if not texto or sum(map(len, texto)) > 40000:
            v['errores'].append(f'{ref} ({resumen}): no se ha podido analizar; hay que leerlo a mano.')
            continue
        derogado = next((t for t in texto if re.search(r'derogad[oa]', t, re.I)
                         and (cert['codigo'] in t or _norm(cert['nombre']) in _norm(t))), None)
        if derogado:
            v['errores'].append(f'CERTIFICADO DEROGADO por {ref} ({boe.titulo(boe.documento(ref))}). Texto: «{derogado[:500]}»')
            continue
        if _solo_otros_anexos(cert, resumen + ' ' + ' '.join(texto)):
            v['comprobado'].append(f'{ref} ({resumen}) solo cambia otros certificados del mismo decreto.')
            continue
        numerado = '\n'.join(f'[{i}] {t}' for i, t in enumerate(texto, 1))
        r = modelo.preguntar_json(
            f"""Eres revisor de normativa de formación profesional. El certificado «{cert['nombre']}» ({cert['codigo']}) es el anexo {cert['anexo'] or '(sin número)'} de: {cert['norma']}
Una norma posterior lo modifica. El BOE lo resume así: «{resumen}».

TEXTO DE LA NORMA POSTERIOR, con los párrafos numerados:
{numerado}

Los cambios dirigidos a OTROS anexos o a otros certificados no le afectan. Decide si ese texto DEROGA este certificado o le cambia alguno de estos elementos: códigos, nombres u horas de módulos y unidades formativas; capacidades y criterios de evaluación; contenidos. NO cuentan como cambio: requisitos de acceso, formación a distancia, orientaciones metodológicas, formadores, espacios, instalaciones, equipamientos ni acreditación de centros.
Responde en JSON: "parrafo" = número del párrafo que dice qué se modifica en este certificado; "explicacion" = una frase en español que diga qué cambia; "afecta" = "si", "no" o "dudoso".""", ESQUEMA, 24576)
        cita = texto[r['parrafo'] - 1] if 1 <= r['parrafo'] <= len(texto) else ''
        concreta = re.search(r'(modific|sustitu|supri|actualiz|corrig|donde dice|figurar)', cita, re.I)
        if r['afecta'] == 'no' and concreta:
            v['comprobado'].append(f"{ref} ({resumen}) no cambia los contenidos ni los criterios. {r['explicacion']} Texto: «{cita if len(cita) <= 600 else cita[:600] + '...'}»")
        else:
            motivo = r['explicacion'] if concreta else 'El modelo no ha señalado ningún párrafo que lo respalde.'
            v['errores'].append(f'{ref} ({resumen}): puede cambiar la formación o derogar el certificado; hay que leerlo a mano. {motivo}')


def revisar(cert, con_modelo=True):
    v = {'aprobado': False, 'errores': [], 'avisos': [], 'correcciones': [], 'comprobado': [], 'fuente': FICHA.format(cert['codigo'])}
    _revisar_extraccion(cert, v)
    if cert['modulos']:
        _revisar_ficha(cert, v)
        _revisar_horas(cert, v)
    if con_modelo and not v['correcciones']:
        _revisar_modificaciones(cert, v)
    v['aprobado'] = not v['errores'] and not v['correcciones']
    return v


def _con_manual(destinos):
    """Los bloques que llevan manual: todos menos las prácticas y los módulos divididos en unidades."""
    return [(b, carpeta) for _, b, carpeta in destinos if not b['codigo'].startswith('MP') and not b.get('unidades')]


def _temas_que_faltan(archivo, b):
    """Números de los temas oficiales que no tienen su título en el Word."""
    titulos = [p.text for p in docx.Document(archivo).paragraphs if p.style.name == 'Heading 1']
    return [n for n in range(1, len(editor.temario(b)) + 1) if not any(re.match(rf'{n}\.\s', t) for t in titulos)]


def comprobar_paquete(ruta, destinos):
    """Lo que falta en el .zip de un certificado; lista vacía si están todos los módulos y unidades con todos sus temas."""
    try:
        with zipfile.ZipFile(ruta) as z:
            if malo := z.testzip():
                return [f'el archivo {malo} está dañado']
            dentro, faltan = {n.rsplit('/', 1)[-1]: n for n in z.namelist()}, []
            for _, b, _ in destinos:
                if f"{b['codigo']}_programa.docx" not in dentro:
                    faltan.append(f"{b['codigo']}: el programa oficial")
            for b, _ in _con_manual(destinos):
                nombre = dentro.get(f"{b['codigo']}_manual.docx")
                if not nombre:
                    faltan.append(f"{b['codigo']}: el manual")
                elif sin := _temas_que_faltan(io.BytesIO(z.read(nombre)), b):
                    faltan.append(f"{b['codigo']}: temas {', '.join(map(str, sin))}")
            return faltan
    except (zipfile.BadZipFile, KeyError, ValueError) as e:
        return [f'no se puede leer ({e})']


def visto_bueno(certificado, destinos):
    """(lo que falta, avisos) de los manuales terminados. Lo que el BOE pide y no se ha cubierto es aviso: ya va en un comentario del Word."""
    faltan, avisos = [], []
    for _, b, carpeta in destinos:
        if not (carpeta / f"{b['codigo']}_programa.docx").exists():
            faltan.append(f"{b['codigo']}: el programa oficial")
    for b, carpeta in _con_manual(destinos):
        codigo, manual = b['codigo'], carpeta / f"{b['codigo']}_manual.docx"
        borrador = editor.BORRADORES / certificado / f'{codigo}.json'
        if not manual.exists() or not borrador.exists():
            faltan.append(f'{codigo}: el manual')
            continue
        d = json.loads(borrador.read_text(encoding='utf-8'))
        if sin := _temas_que_faltan(manual, b):
            faltan.append(f"{codigo}: temas {', '.join(map(str, sin))}")
        if not d.get('completo') or any('revision' not in h or 'repasado' not in h for h in d['temas'].values()):
            faltan.append(f'{codigo}: terminar la redacción o la revisión')
        for n, h in sorted(d['temas'].items(), key=lambda x: int(x[0])):
            if abiertos := [x['codigo'] for q in ('contenidos', 'criterios') for x in h.get(q, []) if x['estado'] != 'cubierto']:
                avisos.append(f"{codigo}, tema {int(n) + 1}: sin cubrir del todo {', '.join(abiertos)}")
            if sin := [*h.get('sin_comprobar', []), *h.get('revision', {}).get('sin_revisar', [])]:
                avisos.append(f"{codigo}, tema {int(n) + 1}: sin comprobar {', '.join(sin)}")
    return faltan, avisos
