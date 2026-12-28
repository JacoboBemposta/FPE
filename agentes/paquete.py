"""Paquete del certificado, o de una parte: un .zip con sus .docx, listo para enviar al docente.

Solo se crea con el visto bueno del Revisor del programa. Si ya existe y está completo, no hay que generar nada.
"""
import json
import os
import time
import zipfile

import boe
import revisor


def ruta(raiz, parte=''):
    """El del certificado entero o, si se pidió solo un módulo o unidad, ADGG0508_UF0510.zip."""
    return raiz / (f"{raiz.name.split('_')[0]}_{parte}.zip" if parte else f'{raiz.name}.zip')


def _archivos(destinos, raiz):
    """[(archivo, nombre dentro del zip)]: el índice, los programas oficiales y los manuales. Las copias y pruebas quedan fuera."""
    lista = [*raiz.glob('*_indice.docx')]
    for _, b, carpeta in destinos:
        lista += [f for f in (carpeta / f"{b['codigo']}_programa.docx", carpeta / f"{b['codigo']}_manual.docx") if f.exists()]
    return [(f, f.relative_to(raiz).as_posix()) for f in lista]


def _al_dia(zip_, archivos):
    """False si algún Word ha cambiado después de comprimirlo, por ejemplo porque el docente lo ha corregido."""
    with zipfile.ZipFile(zip_) as z:
        dentro = set(z.namelist())
        return dentro == {n for _, n in archivos} and all(z.read(n) == f.read_bytes() for f, n in archivos)


def _comprimir(zip_, archivos):
    provisional = zip_.with_suffix('.zip.tmp')
    with zipfile.ZipFile(provisional, 'w', zipfile.ZIP_DEFLATED) as z:
        for f, n in archivos:
            z.write(f, n)
    os.replace(provisional, zip_)  # nunca queda un .zip a medias


def listo(codigo, raiz, destinos, parte=''):
    """¿Hay un .zip completo? Es lo primero que mira el Director cuando se pide un certificado, un módulo o una unidad."""
    z = ruta(raiz, parte)
    if not z.exists():
        print(f'[director] No hay paquete .zip de {parte or codigo}: se generan los manuales que falten.', flush=True)
        return False
    if faltan := revisor.comprobar_paquete(z, destinos):
        print(f'[revisor] Al paquete {z.name} le falta: ' + '; '.join(faltan), flush=True)
        return False
    archivos = _archivos(destinos, raiz)
    if not _al_dia(z, archivos):
        if faltan := revisor.visto_bueno(codigo, destinos)[0]:  # el .zip sigue siendo bueno: no se cambia por algo peor
            print('[revisor] AVISO: los Word de la carpeta han cambiado y no están completos; se conserva el .zip anterior: ' + '; '.join(faltan), flush=True)
        else:
            _comprimir(z, archivos)
            print('[director] Los Word han cambiado desde que se hizo el paquete: actualizado.', flush=True)
    print(f'[revisor] El paquete está completo: {z}', flush=True)
    return True


def cerrar(codigo, raiz, destinos, parte=''):
    """Al terminar los manuales: visto bueno del Revisor y .zip en la carpeta del certificado."""
    faltan, avisos = revisor.visto_bueno(codigo, destinos)
    informe = boe.DATOS / 'informes' / f"{codigo}_{parte + '_' if parte else ''}visto_bueno.json"
    informe.parent.mkdir(parents=True, exist_ok=True)
    informe.write_text(json.dumps({'fecha': time.strftime('%Y-%m-%d %H:%M:%S'), 'visto_bueno': not faltan, 'falta': faltan, 'avisos': avisos}, ensure_ascii=False, indent=1), encoding='utf-8')
    for a in avisos:
        print('[revisor]   aviso', a, flush=True)
    if faltan:
        print('[revisor] Sin visto bueno, no se crea el .zip. Falta: ' + '; '.join(faltan), flush=True)
        return None
    z = ruta(raiz, parte)
    _comprimir(z, _archivos(destinos, raiz))
    if mal := revisor.comprobar_paquete(z, destinos):
        z.unlink()
        print('[revisor] El .zip no ha salido bien y se ha borrado: ' + '; '.join(mal), flush=True)
        return None
    print(f'[revisor] Visto bueno. Paquete preparado: {z}', flush=True)
    return z
