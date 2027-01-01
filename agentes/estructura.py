"""Algunos decretos publican los contenidos como texto corrido, sin distinguir temas, apartados y puntos.

Si otro decreto publica el mismo módulo o unidad, frase por frase, con la jerarquía marcada, se toma de él.
Si no, se toma del PDF oficial del propio decreto, que conserva la numeración, los guiones y los cuadritos que la versión
web pierde: está leído en niveles_boe.json, y solo vale si el texto es idéntico (huella).
Si tampoco, el Director no encarga el manual: cada frase suelta pasaría por un tema y saldría un documento sin sentido.
"""
import hashlib
import json
import re
from pathlib import Path

import boe
import reutilizar

ARCHIVO = boe.DATOS / 'estructuras.json'
DEL_PDF = Path(__file__).with_name('niveles_boe.json')


def falta(b):
    """True si los contenidos no traen su jerarquía: un solo nivel y muchas frases, o demasiados temas para ser temas."""
    c = b['contenidos']
    if b['codigo'].startswith('MP') or not c:
        return False
    base = min(x['nivel'] for x in c)
    return len({x['nivel'] for x in c}) == 1 and len(c) > 15 or sum(x['nivel'] == base for x in c) > 20


def _marcadas():
    """{código: [contenidos con jerarquía]} de todos los certificados del BOE que se pueden leer. Se calcula una vez y se guarda."""
    if ARCHIVO.exists():
        return json.loads(ARCHIVO.read_text(encoding='utf-8'))
    print('[estructura] Buscando los programas del BOE que marcan sus temas (solo la primera vez, un minuto)...', flush=True)
    salida = {}
    for codigo in json.loads(boe.INDICE.read_text(encoding='utf-8')):
        try:
            cert = boe.leer_certificado(codigo)
        except Exception:  # un decreto ilegible no impide mirar los demás
            continue
        for m in cert['modulos']:
            for b in (m, *m['unidades']):
                if b['contenidos'] and not falta(b) and b['contenidos'] not in salida.setdefault(b['codigo'], []):
                    salida[b['codigo']].append(b['contenidos'])
    ARCHIVO.write_text(json.dumps(salida, ensure_ascii=False), encoding='utf-8')
    return salida


def _utiles(contenidos):
    return [x for x in contenidos if reutilizar._llano(x['texto']) != 'contenidos']


def huella(contenidos):
    """Identifica el texto de los contenidos, sin contar espacios ni signos."""
    return hashlib.sha256(re.sub(r'\W', '', ''.join(x['texto'] for x in _utiles(contenidos))).lower().encode()).hexdigest()[:16]


def recuperar(cert):
    """Pone la jerarquía que falte. Devuelve los códigos de los bloques que se quedan sin ella."""
    sin = [b for m in cert['modulos'] for b in (m, *m['unidades']) if falta(b)]
    marcadas = _marcadas() if sin else {}
    del_pdf = json.loads(DEL_PDF.read_text(encoding='utf-8')).get(cert['boe_id'], {}) if sin else {}
    pendientes = []
    for b in sin:
        iguales = [(b['contenidos'], x) for x in marcadas.get(b['codigo'], [])]  # primero enteros: «Contenidos» puede ser un punto de verdad (UF0319)
        for suyos, otros in [*iguales, *((_utiles(x), _utiles(y)) for x, y in iguales)]:
            if len(otros) == len(suyos) and all(reutilizar._misma(x['texto'], y['texto']) for x, y in zip(suyos, otros)):
                b['contenidos'] = [{**x, 'nivel': y['nivel']} for x, y in zip(suyos, otros)]
                print(f"[estructura] {b['codigo']}: temas y apartados tomados de otro decreto que publica el mismo programa", flush=True)
                break
        else:
            suyos = _utiles(b['contenidos'])
            pdf = del_pdf.get(b['codigo'])
            if pdf and len(pdf['niveles']) == len(suyos) and pdf['huella'] == huella(suyos):
                b['contenidos'] = [{**x, 'nivel': int(n)} for x, n in zip(suyos, pdf['niveles'])]
                print(f"[estructura] {b['codigo']}: temas y apartados tomados del PDF oficial del mismo decreto", flush=True)
                continue
            pendientes.append(b['codigo'])
    return pendientes
