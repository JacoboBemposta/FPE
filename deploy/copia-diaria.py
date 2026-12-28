"""Trae a este PC las copias de seguridad del servidor, las mismas que se suben a Drive: copias/AAAA-MM-DD/

    python deploy/copia-diaria.py

La ejecuta cada día la tarea programada «RedFPE copia diaria». Trae también los días que falten y comprueba que cada archivo llega
idéntico. Conserva 30 días, como Drive. Van SIN cifrar y llevan datos personales: la carpeta no se sube a GitHub ni la sirve la web.
"""
import datetime
import hashlib
import logging
import os
import pathlib
import re
import shutil
import subprocess
import sys

COPIAS = pathlib.Path(__file__).resolve().parent.parent / 'copias'
SERVIDOR = 'ubuntu@141.253.195.15'
OPCIONES = ['-i', str(pathlib.Path.home() / '.ssh' / 'oracle_redfpe'), '-o', 'BatchMode=yes', '-o', 'StrictHostKeyChecking=yes', '-o', 'ConnectTimeout=20']
NOMBRE = re.compile(r'(?:db|files|agentes)-(\d{4}-\d{2}-\d{2})\.(?:sql|tar)\.gz')
DIAS = 30


def orden(programa, *resto):
    p = subprocess.run([shutil.which(programa) or programa, *OPCIONES, *resto], stdin=subprocess.DEVNULL, capture_output=True, text=True, errors='replace',
                       timeout=1800, creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))
    if p.returncode:
        raise OSError(p.stderr.strip()[-300:] or f'{programa}: código {p.returncode}')
    return p.stdout


def huella(ruta):
    with open(ruta, 'rb') as f:
        return hashlib.file_digest(f, 'sha256').hexdigest()


def traer():
    limite = (datetime.date.today() - datetime.timedelta(days=DIAS)).isoformat()
    hay, nuevos = {}, 0
    for linea in orden('ssh', SERVIDOR, 'cd ~/backups && sha256sum *.gz').splitlines():
        suma, nombre = linea.split(maxsplit=1)
        nombre = nombre.lstrip('*')
        if (m := NOMBRE.fullmatch(nombre)) and m[1] >= limite:
            hay[nombre] = suma, COPIAS / m[1] / nombre
    if not hay:
        raise OSError('el servidor no tiene copias')
    for nombre, (suma, destino) in sorted(hay.items()):
        if destino.exists() and huella(destino) == suma:
            continue
        destino.parent.mkdir(exist_ok=True)
        provisional = destino.with_name(nombre + '.tmp')
        orden('scp', '-q', f'{SERVIDOR}:backups/{nombre}', str(provisional))
        if huella(provisional) != suma:
            provisional.unlink()
            raise OSError(f'{nombre} no ha llegado igual que en el servidor; se repetirá')
        os.replace(provisional, destino)
        nuevos += 1
    # Solo se retira lo antiguo cuando lo reciente ya está aquí, y solo los archivos de estas copias.
    for dia in COPIAS.iterdir():
        if dia.is_dir() and re.fullmatch(r'\d{4}-\d{2}-\d{2}', dia.name) and dia.name < limite:
            for f in dia.iterdir():
                if NOMBRE.fullmatch(f.name):
                    f.unlink()
            if not any(dia.iterdir()):
                dia.rmdir()
    ultima = max(NOMBRE.fullmatch(n)[1] for n in hay)
    aviso = '' if ultima >= (datetime.date.today() - datetime.timedelta(days=1)).isoformat() else '. AVISO: el servidor no hace copias desde ese día'
    logging.info('bien: %d archivos nuevos, última copia del %s%s', nuevos, ultima, aviso)


if __name__ == '__main__':
    COPIAS.mkdir(exist_ok=True)
    for nombre, texto in (('.gitignore', '*\n'), ('.htaccess', 'Require all denied\n')):
        if not (COPIAS / nombre).exists():
            (COPIAS / nombre).write_text(texto)
    logging.basicConfig(level=logging.INFO, format='%(asctime)s %(message)s', handlers=[logging.FileHandler(COPIAS / 'copias.log', encoding='utf-8'), *([logging.StreamHandler()] if sys.stderr else [])])
    try:
        traer()
    except (OSError, subprocess.SubprocessError) as e:
        logging.info('ERROR: %s', e)
        sys.exit(1)
