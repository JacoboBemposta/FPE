"""Muchos certificados comparten módulos y unidades. Si uno ya está hecho para otro certificado, se aprovecha.

El código no basta: cada certificado se publica en su decreto y el programa puede cambiar. Se compara el texto oficial:
- la tabla de contenidos tiene que ser la misma, salvo la numeración y las erratas;
- los criterios de evaluación que no estén en el otro se marcan como pendientes, para que se redacte solo eso.
"""
import copy
import difflib
import json
import re

import docx
from docx.oxml.ns import qn

import boe
import cobertura
import erratas

BORRADORES = boe.DATOS / 'borradores'
IGUAL = 0.9  # parecido mínimo entre dos frases del BOE para darlas por la misma
NUEVOS = 0.2  # con más criterios nuevos que esto, se redacta entero


def _llano(t):
    return re.sub(r'^\d+(?:\.\d+)*\s+', '', re.sub(r'[\W_]+', ' ', t).casefold().strip())


def _misma(a, b):
    a, b = _llano(a), _llano(b)
    if a == b:
        return True
    if re.findall(r'\d+', a) != re.findall(r'\d+', b):  # una cifra distinta no es una errata
        return False
    return difflib.SequenceMatcher(None, a, b, autojunk=False).ratio() >= IGUAL


def _mismos_puntos(suya, tabla):
    """Los mismos puntos, en el mismo orden y en los mismos temas, aunque un decreto ponga alguno un nivel más arriba (UF0321)."""
    llana = lambda t: [(c.split('.')[0], x.split(' (dentro de «')[0]) for c, x in t]
    return len(suya) == len(tabla) and all(a == b and _misma(x, y) for (a, x), (b, y) in zip(llana(suya), llana(tabla)))


def _otros(codigo_cert, codigo):
    """[(certificado, bloque)] de los demás certificados preparados que tienen ese módulo o unidad."""
    for f in sorted((boe.DATOS / 'certificados').glob('*.json')):
        if f.stem != codigo_cert:
            cert = json.loads(f.read_text(encoding='utf-8'))
            for m in cert['modulos']:
                for b in (m, *m['unidades']):
                    if b['codigo'] == codigo:
                        yield cert, b


def _adaptar(h, n, origen, temas_origen, bloque, temas):
    """El tema con los códigos de criterio de este certificado. Devuelve (tema, criterios nuevos)."""
    h = copy.deepcopy(h)
    antes = cobertura.criterios(origen, temas_origen, n)
    exigencias = h.get('exigencias', {})
    cambio, criterios, nuevos = {}, [], []
    # En lista y no por código: algún programa del BOE repite la numeración (UF0323 tiene dos CE1.3 distintos)
    suyos = h.get('criterios', [])
    if [x['codigo'] for x in suyos] == [c for c, _ in antes]:
        libres = [(c, t, x) for (c, t), x in zip(antes, suyos)]
    else:
        libres = [(c, t, x) for c, t in antes if (x := next((x for x in suyos if x['codigo'] == c and _misma(x['criterio'], t)), None))]
    fijas = {c: v for c, v in exigencias.items() if c not in dict(antes)}  # las de la tabla de contenidos
    for codigo, texto in cobertura.criterios(bloque, temas, n):
        igual = next((x for x in sorted(libres, key=lambda x: x[0] != codigo) if _misma(x[1], texto)), None)
        if igual:
            libres.remove(igual)
            viejo = igual[0]
            cambio.setdefault(viejo, codigo)
            criterios.append({**igual[2], 'codigo': codigo, 'criterio': texto})
            if viejo in exigencias:
                fijas[codigo] = exigencias[viejo]
        else:
            nuevos.append(codigo)
            criterios.append({'codigo': codigo, 'criterio': texto, 'estado': 'falta', 'apartado': f'{n + 1}.1', 'cita': '', 'que_falta': texto, 'puntos': []})
    h['criterios'], h['exigencias'] = criterios, fijas
    h['ejercicios_extra'] = [cambio[c] for c in h.get('ejercicios_extra', []) if c in cambio]
    for s in h['subtemas']:
        for e in s['ejercicios']:
            if 'criterio' in e and e['criterio'] not in cambio:
                e.pop('criterio')  # el ejercicio vale, pero ese criterio no es de este certificado
            elif 'criterio' in e:
                e['criterio'] = cambio[e['criterio']]
    if nuevos:
        h['por_completar'] = True
    return h, nuevos


def manual(cert, bloque, temario, con_ejercicios=False):
    """(borrador adaptado, certificado de origen, criterios nuevos), o None si no hay ninguno que valga."""
    temas, mejor = temario(bloque), None
    tabla = [x for n, t in enumerate(temas) for x in cobertura.contenidos(t, n)]
    for otro, b in _otros(cert['codigo'], bloque['codigo']):
        f = BORRADORES / otro['codigo'] / f"{bloque['codigo']}.json"
        if not temas or not f.exists():
            continue
        d, temas_b = json.loads(f.read_text(encoding='utf-8')), temario(b)
        hechos = d.get('temas', {})
        if not d.get('completo') or 'reparto' not in d or any('revision' not in h or 'repasado' not in h for h in hechos.values()):
            continue
        if any(e['tipo'] != 'propuesta' for h in hechos.values() for s in h['subtemas'] for e in s['ejercicios']) != con_ejercicios:
            continue
        suya = [x for n, t in enumerate(temas_b) for x in cobertura.contenidos(t, n)]
        igual = [c for c, _ in suya] == [c for c, _ in tabla] and all(_misma(x, y) for (_, x), (_, y) in zip(suya, tabla))
        # Con otros niveles solo vale entero y ya revisado: se copia su Word y no hay que redactar nada dentro
        if not igual and not (_mismos_puntos(suya, tabla) and all(h.get('revisado') for h in hechos.values())):
            print(f"[reutilizar] {bloque['codigo']} está hecho en {otro['codigo']}, pero su tabla de contenidos es distinta: no se aprovecha", flush=True)
            continue
        partes = {n: _adaptar(h, int(n), b, temas_b, bloque, temas) for n, h in hechos.items()}
        nuevos = [c for _, x in partes.values() for c in x]
        total = sum(len(h['criterios']) for h, _ in partes.values())
        if nuevos and not igual:
            print(f"[reutilizar] {bloque['codigo']} está hecho en {otro['codigo']}, pero cambian los niveles de la tabla y algún criterio: no se aprovecha", flush=True)
            continue
        if len(nuevos) > NUEVOS * max(total, 1):
            print(f"[reutilizar] {bloque['codigo']} está hecho en {otro['codigo']}, pero cambian {len(nuevos)} de {total} criterios: no se aprovecha", flush=True)
            continue
        if mejor is None or len(nuevos) < len(mejor[2]):
            mejor = {'completo': not nuevos, 'reparto': d['reparto'], 'docx': '', 'reutilizado_de': otro['codigo'],
                     'temas': {n: h for n, (h, _) in partes.items()}, 'en_curso': {}}, otro['codigo'], nuevos
    return mejor


def copiar_word(cert, modulo, bloque, origen, ruta):
    """Copia el Word revisado del certificado `origen` cambiando solo la portada y el pie. False si no se puede: entonces se monta de nuevo."""
    otro = json.loads((boe.DATOS / 'certificados' / f'{origen}.json').read_text(encoding='utf-8'))
    suyo = next((m for m in otro['modulos'] if bloque['codigo'] in (m['codigo'], *(u['codigo'] for u in m['unidades']))), None)
    # materiales/familia/certificado/módulo[/unidad]/archivo
    materiales = ruta.parents[3 if bloque['codigo'] == modulo['codigo'] else 4]
    f = next(materiales.glob(f"*/{origen}_*/**/{bloque['codigo']}_manual.docx"), None)
    if not f or not suyo:
        return False
    doc = docx.Document(str(f))
    cambios = {f"{otro['codigo']} {otro['nombre']}": f"{cert['codigo']} {cert['nombre']}"}
    if bloque['codigo'] != modulo['codigo']:
        cambios[f"{suyo['codigo']} {erratas.sin_erratas(suyo)['nombre']}"] = f"{modulo['codigo']} {modulo['nombre']}"
    hechos = set()
    for t in doc.tables[0]._tbl.iter(qn('w:t')):
        if t.text in cambios:
            hechos.add(t.text)
            t.text = cambios[t.text]
    pies = [t for s in doc.sections for t in s.footer._element.iter(qn('w:t')) if t.text.startswith(f"{origen} · ")]
    if hechos != set(cambios) or not pies:
        return False
    for t in pies:
        t.text = t.text.replace(origen, cert['codigo'], 1)
    doc.save(str(ruta))
    return True


def presentacion(cert, bloque):
    """(diapositivas de otro certificado, su código). Quien las usa comprueba, tema a tema, que el manual dice lo mismo."""
    for otro, _ in _otros(cert['codigo'], bloque['codigo']):
        f = BORRADORES / otro['codigo'] / f"{bloque['codigo']}_diapositivas.json"
        if f.exists():
            hechas = {k: v for k, v in json.loads(f.read_text(encoding='utf-8')).items() if k.isdigit()}
            if hechas:
                return hechas, otro['codigo']
    return {}, ''
