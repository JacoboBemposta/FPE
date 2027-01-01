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
import estadisticas
import estructura
import modelo
import notas
import paquete
import presentacion
import revisor

MATERIALES = Path(__file__).parent / 'materiales'


def reponer_programas(cert, raiz):
    """Vuelve a crear los programas oficiales que se hayan borrado: el paquete los lleva todos."""
    for modulo, b, carpeta in carpetas.crear(cert, raiz):
        ruta = carpeta / f"{b['codigo']}_programa.docx"
        if not ruta.exists():
            documento.crear_bloque(cert, modulo, b, ruta)
            print(f'[director] {ruta.name} faltaba: creado otra vez.')


def dirigir(codigo, salida=MATERIALES):
    """Devuelve (certificado, carpeta) si está aprobado y preparado; None si el revisor lo frena."""
    guardado = boe.DATOS / 'certificados' / f'{codigo}.json'
    indice = next(salida.glob(f'*/{codigo}_*/{codigo}_indice.docx'), None)
    if indice and guardado.exists():
        print(f'[director] {codigo} ya está preparado en {indice.parent}')
        cert = json.loads(guardado.read_text(encoding='utf-8'))
        reponer_programas(cert, indice.parent)
        return cert, indice.parent

    print(f'[director] Buscando {codigo} en el BOE...')
    cert = boe.leer_certificado(codigo)
    estructura.recuperar(cert)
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
    raiz = indice.parent if indice else carpetas.raiz(salida, codigo, cert['nombre'])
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


def delegar_manuales(cert, raiz, solo=None, temas=None, programa='', rehacer=(), prueba='', notas=(), completar=False, ejercicios=False):
    """Un editor por carpeta con contenidos propios. Las prácticas en empresa (MP) no llevan manual."""
    for modulo, b, carpeta in carpetas.crear(cert, raiz):
        if (solo and b['codigo'] not in solo) or b['codigo'].startswith('MP'):
            continue
        if b.get('unidades'):
            print(f"[director] {b['codigo']} tiene unidades formativas: se encarga un Editor_unidad para cada una.")
            continue
        e = editor.Editor(cert, modulo, b, carpeta, programa, prueba, ejercicios)
        e.editar(temas, rehacer, notas, completar)
        if not prueba:
            estadisticas.publicar(cert, modulo, b, carpeta)


def delegar_diapositivas(cert, raiz, solo=None, temas=None, prueba=''):
    """Las diapositivas de los manuales que ya existen en Word, con las correcciones del docente."""
    hechas = 0
    for modulo, b, carpeta in carpetas.crear(cert, raiz):
        if (solo and b['codigo'] not in solo) or b['codigo'].startswith('MP') or b.get('unidades'):
            continue
        hechas += presentacion.Presentacion(cert, modulo, b, carpeta, prueba).hacer(temas)
    if not hechas:
        print('[director] No hay ningún manual del que hacer diapositivas. Primero encarga el manual con --manuales.')


if __name__ == '__main__':
    p = argparse.ArgumentParser(description='Prepara el programa oficial de un certificado y encarga los manuales.')
    p.add_argument('codigo', help='por ejemplo ADGG0508')
    p.add_argument('--manuales', action='store_true', help='encarga los manuales (.docx), sin diapositivas')
    p.add_argument('--diapositivas', action='store_true', help='hace la presentación (.pptx) a partir del manual en Word, con las correcciones que tenga')
    p.add_argument('--solo', nargs='+', metavar='COD', type=str.upper, help='solo estos módulos (con todas sus unidades) o unidades, por ejemplo MF0973_1 o UF0510')
    p.add_argument('--temas', nargs='+', type=int, metavar='N', help='solo estos temas')
    p.add_argument('--programa', default='', help='programa que usa el alumnado, por ejemplo "Microsoft Excel 365"')
    p.add_argument('--rehacer', nargs='+', default=(), metavar='N.N', help='vuelve a redactar solo estos apartados, por ejemplo 1.7 (con --solo)')
    p.add_argument('--prueba', nargs='?', const='prueba', default='', help='trabaja en un documento aparte (_manual_prueba.docx); admite un nombre')
    p.add_argument('--notas', metavar='ARCHIVO', help='notas de quien ha leído el manual, para que el Editor las compruebe (con --solo); formato en notas.py')
    p.add_argument('--completar', action='store_true', help='en los temas ya hechos, encarga solo lo que falte del programa oficial y revisa lo que se añada')
    p.add_argument('--ejercicios', action='store_true', help='ejercicios con datos y solución en lugar de propuestas de actividad (mucho más lento)')
    a = p.parse_args()
    if a.manuales and a.diapositivas:
        p.error('El manual se revisa antes de hacer las diapositivas: usa --manuales y, cuando esté corregido, --diapositivas')
    if a.diapositivas and (a.notas or a.completar or a.rehacer):
        p.error('--notas, --completar y --rehacer son del manual: úsalos con --manuales')
    if a.notas and (not a.solo or len(a.solo) != 1):
        p.error('--notas necesita --solo con un único código')
    if a.rehacer and (not a.solo or len(a.solo) != 1 or not all(re.fullmatch(r'\d+\.(\d+|introduccion)', x) for x in a.rehacer)):
        p.error('--rehacer necesita --solo con un único código y apartados como 1.7 o 1.introduccion')
    codigo = a.codigo.strip().upper()
    if not re.fullmatch(r'[A-Z]{4}\d{4}', codigo):
        sys.exit('El código debe tener 4 letras y 4 números, por ejemplo ADGG0508.')
    if a.manuales and modelo.MOTOR == 'claude' and (problema := modelo.falta()):
        sys.exit(f'[director] No se puede redactar con Claude: {problema}')
    try:
        preparado = dirigir(codigo)
        if not preparado:
            sys.exit(1)
        raiz, destinos = preparado[1], carpetas.crear(*preparado)
        suyos, parte = destinos, ''
        if a.solo:  # solo se trabaja en lo pedido: un módulo con todas sus unidades, o una unidad
            parte = '_'.join(a.solo)
            try:
                a.solo = carpetas.elegir(preparado[0]['modulos'], a.solo)
            except ValueError as e:
                sys.exit(f'[director] {e}')
            suyos = carpetas.parte(destinos, a.solo)
            if all(c.startswith('MP') for c in a.solo):
                sys.exit(f'[director] {parte} son prácticas en empresa: no está en el programa oficial con contenidos propios y no lleva manual')
        if a.manuales and not (a.prueba or a.temas or a.rehacer or a.notas or a.completar) and paquete.listo(codigo, raiz, suyos, parte):
            sys.exit(0)
        if a.manuales and (sin := [b['codigo'] for _, b, carpeta in suyos if estructura.falta(b) and (not a.solo or b['codigo'] in a.solo) and not (carpeta / f"{b['codigo']}_manual.docx").exists()]):
            sys.exit(f"[director] El BOE no distingue temas y apartados en {', '.join(sin)}: publica los contenidos como texto corrido y no hay otro decreto del que tomarlos. No se genera, porque saldría mal"
                     + ('' if a.solo and len(suyos) < 3 else '. Puedes pedir por separado los demás módulos o unidades'))
        if a.manuales:
            delegar_manuales(*preparado, a.solo, a.temas, a.programa, a.rehacer, a.prueba, notas.leer(a.notas) if a.notas else (), a.completar, a.ejercicios)
            if not a.prueba:
                if parte and not a.temas:
                    paquete.cerrar(codigo, raiz, suyos, parte)
                if not parte or not revisor.visto_bueno(codigo, destinos)[0]:  # también al terminar el último que faltaba por separado
                    paquete.cerrar(codigo, raiz, destinos)
        if a.diapositivas:
            delegar_diapositivas(*preparado, a.solo, a.temas, a.prueba)
    except (boe.NoDisponible, PermissionError) as e:
        sys.exit(f'[director] {e}. Si es un .docx, ciérralo en Word y vuelve a lanzarlo: continúa donde se quedó.'
                 if isinstance(e, PermissionError) else f'[director] {e}')
    except requests.RequestException as e:
        sys.exit(f'[director] Fallo de conexión (BOE, ficha u Ollama): {e}')
