"""Director: python director.py CODIGO

Extrae el certificado del BOE, lo pasa al revisor, aplica sus correcciones y, solo con el
visto bueno, encarga las carpetas y guarda en cada una el .docx de su módulo o unidad.
"""
import argparse
import json
import re
import sys
from pathlib import Path

import requests

import boe
import carpetas
import documento
import editor
import revisor

MATERIALES = Path(__file__).parent / 'materiales'


def dirigir(codigo, salida=MATERIALES):
    """Devuelve (certificado, carpeta) si está aprobado y preparado; None si el revisor lo frena."""
    guardado = boe.DATOS / 'certificados' / f'{codigo}.json'
    indice = next(salida.glob(f'{codigo}_*/{codigo}_indice.docx'), None)
    if indice and guardado.exists():
        print(f'[director] {codigo} ya está preparado en {indice.parent}')
        return json.loads(guardado.read_text(encoding='utf-8')), indice.parent

    print(f'[director] Buscando {codigo} en el BOE...')
    cert = boe.leer_certificado(codigo)
    print(f"[director] {cert['nombre']} ({cert['horas']} h), {cert['boe_id']}: {len(cert['modulos'])} módulos")

    aplicadas = []
    for vuelta in (1, 2):
        print(f'[revisor] Revisión {vuelta}...')
        v = revisor.revisar(cert)
        if not v['correcciones'] or vuelta == 2:
            break
        for c in v['correcciones']:
            b = c['bloque']
            b[c['campo']] = c['despues']
            aplicadas.append(f"{b['codigo']} {b['nombre'][:60]}: {c['campo']} «{c['antes']}» en el BOE, corregido a "
                             f"«{c['despues']}» según la ficha oficial.")
            print('[director] Corrección:', aplicadas[-1])
    for c in v['comprobado']:
        print('[revisor]   ok   ', c)
    for a in v['avisos']:
        print('[revisor]   aviso', a)
    for e in v['errores']:
        print('[revisor]   ERROR', e)
    if not v['aprobado']:
        f = boe.DATOS / 'informes' / f'{codigo}.json'
        f.parent.mkdir(parents=True, exist_ok=True)
        f.write_text(json.dumps({k: v[k] for k in ('errores', 'avisos', 'comprobado', 'fuente')}, ensure_ascii=False, indent=1), encoding='utf-8')
        print(f'[director] SIN visto bueno: no se crea nada. Informe: {f}')
        return None

    print('[revisor] Visto bueno.')
    v['aplicadas'] = aplicadas
    raiz = indice.parent if indice else salida / carpetas.nombre_carpeta(codigo, cert['nombre'], 60)
    destinos = carpetas.crear(cert, raiz)
    print(f'[carpetas] {len(destinos)} carpetas en {raiz}')
    for modulo, b, carpeta in destinos:
        ruta = carpeta / f"{b['codigo']}_programa.docx"
        if ruta.exists():
            print(f'[director] {ruta.name} ya existía; no se toca.')
            continue
        documento.crear_bloque(cert, modulo, b, ruta)
        print(f'[director] {ruta.relative_to(raiz)}')
    # El índice se guarda al final: si existe, el certificado está completo.
    guardado.parent.mkdir(parents=True, exist_ok=True)
    guardado.write_text(json.dumps(cert, ensure_ascii=False, indent=1), encoding='utf-8')
    if not indice:
        documento.crear_indice(cert, v, raiz / f'{codigo}_indice.docx')
    print(f'[director] {codigo}_indice.docx. Terminado.')
    return cert, raiz


def delegar_manuales(cert, raiz, solo=None, temas=None, programa='', rehacer=(), prueba=''):
    """Un editor por carpeta con contenidos propios. Las prácticas en empresa (MP) no llevan manual."""
    for modulo, b, carpeta in carpetas.crear(cert, raiz):
        if (solo and b['codigo'] not in solo) or b['codigo'].startswith('MP'):
            continue
        if b.get('unidades'):
            print(f"[director] {b['codigo']} tiene unidades formativas: se encarga un Editor_unidad para cada una.")
            continue
        editor.Editor(cert, modulo, b, carpeta, programa, prueba).editar(temas, rehacer)


if __name__ == '__main__':
    p = argparse.ArgumentParser(description='Prepara el programa oficial de un certificado y encarga los manuales.')
    p.add_argument('codigo', help='por ejemplo ADGG0508')
    p.add_argument('--manuales', action='store_true', help='encarga los manuales a los editores')
    p.add_argument('--solo', nargs='+', metavar='COD', help='solo estos módulos o unidades, por ejemplo MF0973_1')
    p.add_argument('--temas', nargs='+', type=int, metavar='N', help='solo estos temas')
    p.add_argument('--programa', default='', help='programa que usa el alumnado, por ejemplo "Microsoft Excel 365"')
    p.add_argument('--rehacer', nargs='+', default=(), metavar='N.N', help='vuelve a redactar solo estos apartados, por ejemplo 1.7 (con --solo)')
    p.add_argument('--prueba', nargs='?', const='prueba', default='', help='trabaja en un documento aparte (_manual_prueba.docx); admite un nombre')
    a = p.parse_args()
    if a.rehacer and (not a.solo or len(a.solo) != 1 or not all(re.fullmatch(r'\d+\.(\d+|introduccion)', x) for x in a.rehacer)):
        p.error('--rehacer necesita --solo con un único código y apartados como 1.7 o 1.introduccion')
    codigo = a.codigo.strip().upper()
    if not re.fullmatch(r'[A-Z]{4}\d{4}', codigo):
        sys.exit('El código debe tener 4 letras y 4 números, por ejemplo ADGG0508.')
    try:
        preparado = dirigir(codigo)
        if not preparado:
            sys.exit(1)
        if a.manuales:
            delegar_manuales(*preparado, a.solo, a.temas, a.programa, a.rehacer, a.prueba)
    except (boe.NoDisponible, PermissionError) as e:
        sys.exit(f'[director] {e}. Si es un .docx, ciérralo en Word y vuelve a lanzarlo: continúa donde se quedó.'
                 if isinstance(e, PermissionError) else f'[director] {e}')
    except requests.RequestException as e:
        sys.exit(f'[director] Fallo de conexión (BOE, ficha u Ollama): {e}')
