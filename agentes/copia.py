"""Trae a este PC los documentos que se generan en el servidor, a la misma carpeta: materiales/familia/certificado/módulo/unidad.

    python copia.py

tunel.py lo hace solo cada diez minutos. Nunca borra ni pisa nada: si aquí hay otra versión del mismo documento, porque se ha
corregido en este PC, la del servidor se guarda al lado con «(servidor)» en el nombre.
"""
import hashlib
import io
import json
import logging
import os
import pathlib
import subprocess
import tarfile
import zipfile

AQUI = pathlib.Path(__file__).parent
MATERIALES = AQUI / 'materiales'
REGISTRO = AQUI / 'datos' / 'copia.json'  # {'desde': fecha del último, 'archivos': {ruta: huella de lo que se trajo}}
MARGEN = 600  # se repasa lo de los últimos diez minutos: puede haberse copiado a medio guardar


def huella(datos):
    """La del contenido. Un Word o PowerPoint lleva dentro la fecha en que se creó, que aquí no cuenta."""
    try:
        with zipfile.ZipFile(io.BytesIO(datos)) as z:
            datos = '\n'.join(f'{i.filename} {i.CRC}' for i in sorted(z.infolist(), key=lambda i: i.filename) if i.filename != 'docProps/core.xml').encode()
    except zipfile.BadZipFile:
        pass
    return hashlib.sha256(datos).hexdigest()


def _entero(nombre, datos):
    if not nombre.lower().endswith(('.docx', '.pptx', '.zip')):
        return True
    try:
        with zipfile.ZipFile(io.BytesIO(datos)) as z:
            return z.testzip() is None
    except zipfile.BadZipFile:
        return False


def _guardar(destino, datos):
    destino.parent.mkdir(parents=True, exist_ok=True)
    provisional = destino.with_name(destino.name + '.tmp')
    provisional.write_bytes(datos)
    os.replace(provisional, destino)


def traer(orden, materiales=MATERIALES, registro=REGISTRO):
    """orden: la que se conecta y ejecuta la entrega, a falta de la fecha. Devuelve las rutas guardadas."""
    r = json.loads(registro.read_text(encoding='utf-8')) if registro.exists() else {'desde': 0, 'archivos': {}}
    p = subprocess.run([*orden, str(max(0, int(r['desde']) - MARGEN))], stdin=subprocess.DEVNULL, capture_output=True, timeout=900, creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))
    if p.returncode:
        raise OSError(p.stderr.decode(errors='replace').strip()[-300:] or f'código {p.returncode}')
    base, nuevos, ultimo, pendientes = materiales.resolve(), [], r['desde'], []
    with tarfile.open(fileobj=io.BytesIO(p.stdout)) as t:
        for m in t:
            destino = (materiales / m.name).resolve()
            if not m.isfile() or not destino.is_relative_to(base):
                continue
            nombre, datos = destino.relative_to(base).as_posix(), t.extractfile(m).read()
            if not _entero(nombre, datos):
                pendientes.append(m.mtime)
                continue
            suya = huella(datos)
            try:
                if r['archivos'].get(nombre) != suya:
                    mia = huella(destino.read_bytes()) if destino.exists() else None
                    if mia not in (None, suya, r['archivos'].get(nombre)):
                        destino = destino.with_name(f'{destino.stem} (servidor){destino.suffix}')
                    if mia != suya:
                        _guardar(destino, datos)
                        nuevos.append(destino.relative_to(base).as_posix())
                    r['archivos'][nombre] = suya
            except PermissionError:  # abierto en Word: la próxima vez
                pendientes.append(m.mtime)
                continue
            ultimo = max(ultimo, m.mtime)
    r['desde'] = min([ultimo, *pendientes])
    _guardar(registro, json.dumps(r, ensure_ascii=False, indent=1).encode())
    return nuevos


def main():
    import tunel
    hay = traer(tunel.ENTREGA)
    print('\n'.join(hay) or 'No hay documentos nuevos en el servidor.')


if __name__ == '__main__':
    main()
