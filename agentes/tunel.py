"""Presta el modelo de este PC al servidor: mantiene abierta una conexión SSH y la repone si se corta.

    pythonw tunel.py

En el servidor, 127.0.0.1:11435 pasa a ser el Ollama de este equipo. No abre ningún puerto en la red de casa: es este PC
el que llama, solo a la IP del servidor de Oracle, y solo si su huella SSH es la que ya conoce. Nadie más puede usar la conexión.
La clave (~/.ssh/redfpe_tunel) solo sirve para esto y para traer los documentos generados (copia.py): con ella no se puede
entrar en el servidor ni ejecutar otra cosa.
Queda anotado en datos/tunel.log.
"""
import logging
import logging.handlers
import os
import pathlib
import shutil
import socket
import subprocess
import sys
import threading
import time

import copia
import modelo

DESTINO = os.environ.get('TUNEL_DESTINO', 'ubuntu@141.253.195.15')  # la IP, no el dominio: así un cambio en el DNS no lleva a otro equipo
CLAVE = pathlib.Path(os.environ.get('TUNEL_CLAVE', pathlib.Path.home() / '.ssh' / 'redfpe_tunel'))
PUERTO = os.environ.get('TUNEL_PUERTO', '11435')
OCULTO = getattr(subprocess, 'CREATE_NO_WINDOW', 0)
SSH = [shutil.which('ssh') or 'ssh', '-T', '-i', str(CLAVE), '-o', 'IdentitiesOnly=yes', '-o', 'BatchMode=yes', '-o', 'StrictHostKeyChecking=yes',
       '-o', 'ServerAliveInterval=30', '-o', 'ServerAliveCountMax=3', '-o', 'ConnectTimeout=20']
ENTREGA = [*SSH, DESTINO]
ORDEN = [*SSH, '-N', '-o', 'ExitOnForwardFailure=yes', '-R', f'127.0.0.1:{PUERTO}:127.0.0.1:11434', DESTINO]


def arrancar_ollama():
    if modelo.falta() == 'no responde' and (programa := shutil.which('ollama')):
        logging.info('Ollama no responde: se arranca')
        subprocess.Popen([programa, 'serve'], stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, creationflags=OCULTO)


def copiar():
    """Cada diez minutos, trae los documentos nuevos. Va aparte: si falla, la conexión del modelo sigue."""
    antes = None
    while True:
        try:
            for f in copia.traer(ENTREGA):
                logging.info('copiado del servidor: %s', f)
            antes = None
        except Exception as e:
            if str(e) != antes:  # el mismo fallo, una sola vez
                logging.info('no se han podido copiar los documentos: %s', e)
            antes = str(e)
        time.sleep(600)


def main():
    unico = socket.socket()
    try:
        unico.bind(('127.0.0.1', 47312))
    except OSError:
        sys.exit('La conexión ya está abierta en otro programa.')
    (modelo.LATIDO.parent).mkdir(exist_ok=True)
    logging.basicConfig(level=logging.INFO, format='%(asctime)s %(message)s', handlers=[
        logging.handlers.RotatingFileHandler(modelo.LATIDO.parent / 'tunel.log', maxBytes=200_000, backupCount=1, encoding='utf-8')])
    threading.Thread(target=copiar, daemon=True).start()
    while True:
        arrancar_ollama()
        inicio = time.time()
        logging.info('conectando con el servidor')
        r = subprocess.run(ORDEN, stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE, text=True, errors='replace', creationflags=OCULTO)
        logging.info('conexión cerrada tras %d s: %s', time.time() - inicio, r.stderr.strip()[-300:] or r.returncode)
        time.sleep(30)


if __name__ == '__main__':
    main()
