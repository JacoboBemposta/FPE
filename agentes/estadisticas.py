"""Datos de cada manual terminado, para el panel de administración de la web: duración, tamaño, cobertura del BOE, correcciones y dudas.

Los publica el Director al terminar cada manual, en datos/estadisticas/CERTIFICADO/CODIGO.json. No usa el modelo.
Para los manuales que ya estaban hechos: python estadisticas.py MAPN0109
"""
import datetime
import json
import os
import re
import sys

from docx import Document

import boe

CARPETA = boe.DATOS / 'estadisticas'
EMPIEZA = re.compile(r'^\[\w+\] ((?:MF|UF)\d{4}(?:_\d)?) .*Empieza a las (\d\d):(\d\d):(\d\d)')
RESUMEN = re.compile(r'^\[\w+\] RESUMEN: .*Tiempo de esta ejecución: (\d+) h (\d+) min')
REPASADO = re.compile(r'repasado el tema \d+: (\d+) textos y (\d+) soluciones corregidos, .*?(\d+) s$')
FASES = (  # lo que dura cada paso, según el registro
    ('redaccion', re.compile(r'^      .+: \d+ palabras, (\d+) s')),
    ('programa', re.compile(r'\] (?:lista cerrada del programa oficial|tabla de contenidos|criterios de evaluación), tema \d+: .*?(\d+) s$')),
    ('revision', re.compile(r'\] revisado el tema \d+: .*?(\d+) s$')),
)


def tiempos(certificado, codigo, registros=None):
    """Suma de todas las veces que se ha trabajado en el manual, también las interrumpidas. None si no hay registros."""
    total, fases, veces, repaso = 0, dict.fromkeys(('redaccion', 'programa', 'revision', 'repaso'), 0), 0, 0
    for f in sorted((registros or boe.DATOS / 'registros').glob(f'{certificado}_manuales*.log')):
        nombre = re.search(r'_(\d{8}_\d{6})\.log$', f.name)
        if 'prueba' in f.name or not nombre:
            continue
        ahora = datetime.datetime.strptime(nombre[1], '%Y%m%d_%H%M%S')
        tramos, repasando = [], False  # [código, empieza, duración según el Editor]
        for linea in f.read_text(encoding='utf-8', errors='replace').splitlines():
            if m := EMPIEZA.match(linea):
                hora = ahora.replace(hour=int(m[2]), minute=int(m[3]), second=int(m[4]))
                ahora = hora + datetime.timedelta(days=hora < ahora - datetime.timedelta(minutes=1))  # ha pasado la medianoche
                tramos.append([m[1], ahora, None])
                repasando = False
            elif tramos and tramos[-1][0] == codigo:
                if m := RESUMEN.match(linea):
                    tramos[-1][2] = int(m[1]) * 3600 + int(m[2]) * 60
                elif m := REPASADO.search(linea):
                    fases['repaso'] += int(m[3])
                    repaso += int(m[1]) + int(m[2])
                    repasando = False
                elif '] repaso del tema ' in linea:
                    repasando = True  # lo que se redacte ahora ya cuenta dentro del repaso
                elif not repasando:
                    for fase, patron in FASES:
                        if m := patron.search(linea):
                            fases[fase] += int(m[1])
        fin = datetime.datetime.fromtimestamp(f.stat().st_mtime)
        for i, (c, empieza, duracion) in enumerate(tramos):
            if c == codigo:
                veces += 1
                hasta = tramos[i + 1][1] if i + 1 < len(tramos) else fin
                total += duracion if duracion is not None else max(0, int((hasta - empieza).total_seconds()))
    if not veces:
        return None
    total = max(total, sum(fases.values()))
    return {'total': total, 'fases': {**fases, 'otros': total - sum(fases.values())}, 'veces': veces, 'corregidos_repaso': repaso}


def calcular(cert, modulo, b, carpeta):
    """Los datos de un manual, o None si no está terminado."""
    codigo, ruta = b['codigo'], carpeta / f"{b['codigo']}_manual.docx"
    borrador = boe.DATOS / 'borradores' / cert['codigo'] / f'{codigo}.json'
    if not ruta.exists() or not borrador.exists():
        return None
    d = json.loads(borrador.read_text(encoding='utf-8'))
    temas = [h for _, h in sorted(d['temas'].items(), key=lambda x: int(x[0]))]
    if not d.get('completo') or any('revision' not in h or 'repasado' not in h for h in temas):
        return None
    doc, t = Document(ruta), tiempos(cert['codigo'], codigo)
    exigido = {q: [x for h in temas for x in h.get(q, [])] for q in ('contenidos', 'criterios')}
    revisiones = [h['revision'] for h in temas]
    return {
        'certificado': cert['codigo'], 'certificado_nombre': cert['nombre'],
        'modulo': modulo['codigo'], 'modulo_nombre': modulo['nombre'],
        'codigo': codigo, 'nombre': b['nombre'], 'horas': b['horas'],
        'terminado': datetime.datetime.fromtimestamp(ruta.stat().st_mtime).strftime('%Y-%m-%d %H:%M:%S'),
        'temas': len(temas), 'apartados': sum(len(h['subtemas']) for h in temas),
        'palabras': sum(len(''.join(x.text or '' for x in p.iter() if x.tag.endswith('}t')).split()) for p in doc.element.body.iter() if p.tag.endswith('}p')),
        'cobertura': {q: {'cubiertos': sum(x['estado'] == 'cubierto' for x in lista), 'total': len(lista)} for q, lista in exigido.items()},
        'incompletos': [f"{x['codigo']} {x['criterio']}" for lista in exigido.values() for x in lista if x['estado'] != 'cubierto'],
        'corregidos': sum(len(r['cambios']) + len(r.get('soluciones', {}).get('cambios', [])) for r in revisiones) + (t['corregidos_repaso'] if t else 0),
        'comentarios': len(list(doc.comments)),
        'sin_comprobar': sum(len(h.get('sin_comprobar', [])) + len(h['revision'].get('sin_revisar', [])) for h in temas),
        'tiempo': t and {k: t[k] for k in ('total', 'fases', 'veces')},
    }


def publicar(cert, modulo, b, carpeta):
    """Nunca interrumpe el trabajo: si algo falla, el manual sigue siendo válido."""
    try:
        f = CARPETA / cert['codigo'] / f"{b['codigo']}.json"
        manual = carpeta / f"{b['codigo']}_manual.docx"
        if f.exists() and manual.exists() and f.stat().st_mtime >= manual.stat().st_mtime:
            return  # no ha cambiado
        if not (datos := calcular(cert, modulo, b, carpeta)):
            return
        f.parent.mkdir(parents=True, exist_ok=True)
        provisional = f.with_suffix('.tmp')
        provisional.write_text(json.dumps(datos, ensure_ascii=False, indent=1), encoding='utf-8')
        os.replace(provisional, f)
        print(f"[director] Estadísticas de {b['codigo']} publicadas en el panel.", flush=True)
    except Exception as e:
        print(f"[director] AVISO: sin estadísticas de {b['codigo']}: {type(e).__name__}: {e}", flush=True)


if __name__ == '__main__':
    import carpetas
    import director
    if len(sys.argv) != 2 or not re.fullmatch(r'[A-Z]{4}\d{4}', sys.argv[1]):
        sys.exit(__doc__)
    if not (preparado := director.dirigir(sys.argv[1])):
        sys.exit(1)
    for m, b, c in carpetas.crear(*preparado):
        if not b.get('unidades') and not b['codigo'].startswith('MP'):
            publicar(preparado[0], m, b, c)
