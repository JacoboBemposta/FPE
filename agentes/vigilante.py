"""Vigilante: lanza el trabajo del Director, comprueba que avanza y, si se para, lo pone otra vez en marcha.

Es un programa aparte y no usa el modelo: así no gasta tiempo ni memoria, y sigue funcionando aunque el modelo falle.
Se usa igual que director.py, con las mismas opciones:

    python vigilante.py ADGG0508 --manuales --solo MF0973_1

Qué hace:
- el trabajo se corta: lo relanza y el Editor sigue por donde iba;
- no avanza en MINUTOS_PARADO: lo da por colgado, lo cierra y lo relanza;
- Ollama no responde: lo arranca o, si está en otro equipo (AGENTES_REMOTO=1), espera a que vuelva;
- un archivo está abierto en Word o PowerPoint: espera a que se cierre;
- el mismo fallo se repite sin que haya avanzado nada: se detiene y avisa, porque insistir no lo va a arreglar.
Todo queda en datos/registros/ y el estado, en datos/estado.json. Solo toca los procesos que ha abierto él.
"""
import json
import os
import pathlib
import re
import shutil
import socket
import subprocess
import sys
import threading
import time

import modelo

AQUI = pathlib.Path(__file__).parent
DATOS = AQUI / 'datos'
MINUTOS_PARADO = float(os.environ.get('VIGILANTE_MINUTOS', 25))  # la consulta más larga corta a los 10 minutos
REPETICIONES = 3  # fallos seguidos sin avanzar
TOPE = 8  # veces que puede salir el mismo fallo en todo el trabajo, aunque avance algo
CADA = float(os.environ.get('VIGILANTE_CADA', 10))
ESPERA = float(os.environ.get('VIGILANTE_ESPERA', 20))
RITMO = DATOS / 'ritmo.json'  # minutos por apartado o criterio del programa oficial, según los temas ya hechos en este equipo
MINUTOS_PARTE = 9.0  # hasta que haya uno propio
PUERTO = 47311  # sirve solo para que no haya dos vigilantes a la vez
ORDEN = [sys.executable, '-u', str(AQUI / os.environ.get('VIGILANTE_PROGRAMA', 'director.py'))]


class Vigilante:
    def __init__(self, argumentos):
        self.argumentos, self.inicio, self.incidencias = argumentos, time.time(), []
        carpeta = DATOS / 'registros'
        carpeta.mkdir(parents=True, exist_ok=True)
        self.registro = carpeta / f"{re.sub(r'[^A-Za-z0-9_]+', '_', ' '.join(argumentos))[:60].strip('_')}_{time.strftime('%Y%m%d_%H%M%S')}.log"
        self.ultimas, self.visto, self.proceso, self.contado = [], time.time(), None, (None, '')
        self.tema_desde, self.ultimo_estado = self.inicio, self.inicio  # cuándo empezó el tema en curso, sin contar las paradas
        self.hecho, self.quedan, self.entero = None, [], False  # partes hechas, las de cada tema que falta y si el tema en curso se ha visto entero
        try:
            self.ritmo = float(json.loads(RITMO.read_text(encoding='utf-8'))['minutos_por_parte'])
        except (OSError, ValueError, KeyError, TypeError):
            self.ritmo = MINUTOS_PARTE

    def decir(self, texto):
        self._escribir(f"[vigilante {time.strftime('%H:%M:%S')}] {texto}")

    def _escribir(self, linea):
        print(linea, flush=True)
        with self.registro.open('a', encoding='utf-8') as f:
            f.write(linea + '\n')

    def estado(self, situacion, detalle=''):
        ahora = time.time()
        if situacion != 'trabajando' or ahora - self.ultimo_estado > CADA + 60:  # parado, o el PC suspendido: ese rato no es del tema
            self.tema_desde += ahora - self.ultimo_estado
        self.ultimo_estado, progreso = ahora, self._progreso()
        (DATOS / 'estado.json').write_text(json.dumps({
            'trabajo': ' '.join(self.argumentos), 'situacion': situacion, 'detalle': detalle, 'progreso': progreso, 'acaba': self._acaba(ahora) if situacion == 'trabajando' else None, 'empezo': time.strftime('%Y-%m-%d %H:%M:%S', time.localtime(self.inicio)),
            'actualizado': time.strftime('%Y-%m-%d %H:%M:%S'), 'incidencias': self.incidencias, 'registro': str(self.registro)}, ensure_ascii=False, indent=1), encoding='utf-8')

    def _progreso(self):
        """«3 de 28 temas», o vacío si aún no se sabe. Se calcula solo cuando se ha guardado algo nuevo."""
        if '--manuales' not in self.argumentos or '--temas' in self.argumentos:
            return ''
        avance = self._avance()
        if avance != self.contado[0]:
            try:
                import carpetas
                import cobertura
                import editor
                codigo = self.argumentos[0].upper()
                solo = [x.upper() for x in self.argumentos if re.fullmatch(r'(?:MF|UF)\w+', x, re.I)]
                cert = json.loads((DATOS / 'certificados' / f'{codigo}.json').read_text(encoding='utf-8'))
                solo = carpetas.elegir(cert['modulos'], solo)
                # Una unidad que se repite en varios módulos se redacta una sola vez.
                bloques = {b['codigo']: b for m in cert['modulos'] for b in (m['unidades'] or [m]) if not b['codigo'].startswith('MP') and (not solo or b['codigo'] in solo)}.values()
                hechos, temas, peso, quedan, empezado = 0, 0, 0, [], False
                for b in bloques:
                    f = DATOS / 'borradores' / codigo / f"{b['codigo']}.json"
                    borrador = json.loads(f.read_text(encoding='utf-8'))['temas'] if f.exists() else {}
                    temario = editor.temario(b)
                    temas += len(temario)
                    for n, t in enumerate(temario):
                        # Lo que lleva tiempo es cada apartado (explicación, ejemplo, actividad y preguntas) y cada criterio; los puntos sueltos, poco.
                        partes = len(t['subtemas']) + len(cobertura.criterios(b, temario, n))
                        h = borrador.get(str(n)) or {}
                        if 'repasado' in h:
                            hechos, peso = hechos + 1, peso + partes
                        else:
                            empezado = empezado or not quedan and bool(h)
                            quedan.append(partes)
                self._medir(peso, quedan, empezado)
                self.contado = (avance, f'{hechos} de {temas} temas')
            except (OSError, ValueError, KeyError):  # aún no está el programa o se está guardando: se mira en la próxima
                pass
        return self.contado[1]

    def _medir(self, peso, quedan, empezado):
        """Al acabar un tema, ajusta el ritmo con lo que ha tardado de verdad y lo guarda para los próximos trabajos."""
        ahora = time.time()
        if self.hecho is None:
            self.entero = not empezado  # si venía a medias de otro día, su tiempo no sirve para medir
        elif peso > self.hecho:
            if self.entero:
                self.ritmo = (self.ritmo + (ahora - self.tema_desde) / 60 / (peso - self.hecho)) / 2
                RITMO.write_text(json.dumps({'minutos_por_parte': round(self.ritmo, 2)}), encoding='utf-8')
            self.tema_desde, self.entero = ahora, True
        self.hecho, self.quedan = peso, quedan

    def _acaba(self, ahora):
        """Hora aproximada de finalización (segundos desde 1970), o None si no se sabe. No usa el modelo."""
        if self.hecho is None or not self.contado[1]:
            return None
        este, *otros = [e * self.ritmo * 60 for e in self.quedan] or [0]
        return round(max(self.tema_desde + este, ahora + este / 10) + sum(otros) + 120)  # al final, montar el documento y el paquete

    def incidencia(self, texto):
        self.incidencias.append(f"{time.strftime('%Y-%m-%d %H:%M:%S')} {texto}")
        self.decir(texto)
        self.estado('recuperando', texto)

    def _leer(self, salida):
        for linea in salida:
            self.visto = time.time()
            linea = linea.rstrip('\n')
            self.ultimas = [*self.ultimas[-40:], linea]
            self._escribir(linea)

    @staticmethod
    def _latido():
        return modelo.LATIDO.stat().st_mtime if modelo.LATIDO.exists() else 0

    @staticmethod
    def _avance():
        """Cuándo se guardó trabajo por última vez."""
        return max((f.stat().st_mtime for f in (DATOS / 'borradores').rglob('*.json')), default=0)

    def _ejecutar(self):
        """Lanza el trabajo una vez. Devuelve (código de salida, si se colgó)."""
        self.ultimas, self.visto = [], time.time()
        p = self.proceso = subprocess.Popen([*ORDEN, *self.argumentos], stdin=subprocess.DEVNULL, stdout=subprocess.PIPE, stderr=subprocess.STDOUT,
                                            text=True, encoding='utf-8', errors='replace', cwd=AQUI, env={**os.environ, 'PYTHONIOENCODING': 'utf-8'})
        lector = threading.Thread(target=self._leer, args=(p.stdout,), daemon=True)
        lector.start()
        colgado, antes = False, time.time()
        while p.poll() is None:
            time.sleep(min(CADA, 1) if time.time() - self.visto < 3 else CADA)
            ahora = time.time()
            if ahora - antes > CADA + 60:  # el PC ha estado suspendido: ese rato no cuenta
                self.decir('el PC ha estado suspendido; se sigue')
                self.visto = ahora
            antes = ahora
            self.estado('trabajando', self.ultimas[-1] if self.ultimas else '')
            if ahora - max(self.visto, self._latido()) > MINUTOS_PARADO * 60:
                colgado = True
                self._cerrar()
                break
        p.wait()
        lector.join(10)
        return p.returncode, colgado

    def _cerrar(self):
        if self.proceso and self.proceso.poll() is None:
            self.proceso.terminate()
            try:
                self.proceso.wait(20)
            except subprocess.TimeoutExpired:
                self.proceso.kill()

    def _ollama(self):
        """Comprueba que Ollama responde y tiene el modelo; si no responde, lo arranca. Devuelve el problema que no puede resolver, o vacío."""
        if modelo.REMOTO:  # está en otro equipo: no se puede arrancar desde aquí
            if modelo.falta() == 'no responde':
                self.incidencia('el PC del modelo está apagado o sin conexión: se espera')
                while modelo.falta() == 'no responde':
                    self.estado('esperando', 'El PC del modelo está apagado o sin conexión')
                    time.sleep(30)
            return modelo.falta()
        for intento in range(3):
            if (problema := modelo.falta()) != 'no responde':
                return problema
            if not (programa := shutil.which('ollama')):
                return 'Ollama no está instalado o no se encuentra'
            self.incidencia(f'Ollama no responde: se arranca (intento {intento + 1} de 3)')
            subprocess.Popen([programa, 'serve'], stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                             creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0) | getattr(subprocess, 'DETACHED_PROCESS', 0))
            time.sleep(ESPERA)
        return '' if not modelo.falta() else 'Ollama no arranca'

    def _causa(self, codigo, colgado):
        if colgado:
            return f'llevaba {MINUTOS_PARADO:.0f} minutos sin avanzar'
        utiles = [x.strip() for x in self.ultimas if x.strip()]
        return next((x for x in reversed(utiles) if re.match(r'\w*(?:Error|Exception|Interrupt)\b|\[director\]', x)), utiles[-1] if utiles else f'salida {codigo}')[:300]

    def vigilar(self):
        self.decir(f"empieza: {' '.join(self.argumentos)}. Registro: {self.registro}")
        anterior, veces, avance, cuenta = None, 0, self._avance(), {}
        while True:
            if problema := self._ollama():
                return self._rendirse(problema)
            if shutil.disk_usage(AQUI).free < 2e9:
                return self._rendirse('quedan menos de 2 GB libres en el disco')
            codigo, colgado = self._ejecutar()
            if codigo == 0 and not colgado:
                self.decir(f'terminado en {(time.time() - self.inicio) / 60:.0f} minutos, con {len(self.incidencias)} incidencias resueltas')
                self.estado('terminado')
                return 0
            causa, nuevo = self._causa(codigo, colgado), self._avance()
            if codigo == 2 and 'error:' in causa or 'El código debe tener' in causa or 'SIN visto bueno' in causa or 'no está en el programa oficial' in causa or 'no distingue temas' in causa:
                return self._rendirse(causa)  # la orden está mal o faltan datos oficiales: repetir no sirve
            if 'ciérralo en Word' in causa:
                self.incidencia(f'un archivo está abierto y no se puede guardar; se vuelve a probar en {ESPERA * 6:.0f} segundos. {causa}')
                time.sleep(ESPERA * 6)
                continue
            veces = veces + 1 if causa == anterior and nuevo <= avance else 1
            anterior, avance = causa, nuevo
            cuenta[causa] = cuenta.get(causa, 0) + 1
            if veces >= REPETICIONES or cuenta[causa] >= TOPE:
                return self._rendirse(f'el mismo fallo {max(veces, cuenta[causa])} veces: {causa}')
            self.incidencia(f'el trabajo se ha parado ({causa}). Se relanza y sigue por donde iba')
            time.sleep(ESPERA)

    def _rendirse(self, motivo):
        self.incidencias.append(f"{time.strftime('%Y-%m-%d %H:%M:%S')} DETENIDO: {motivo}")
        self.decir(f'DETENIDO, hace falta que lo mire una persona: {motivo}')
        self.decir('Lo hecho está guardado. Cuando esté resuelto, repite la misma orden y seguirá por donde iba.')
        self.estado('detenido', motivo)
        return 1


if __name__ == '__main__':
    if len(sys.argv) < 2 or sys.argv[1] in ('-h', '--help'):
        sys.exit(__doc__)
    unico = socket.socket()
    try:
        unico.bind(('127.0.0.1', PUERTO))
    except OSError:
        sys.exit('[vigilante] Ya hay otro trabajo en marcha. Espera a que termine: su estado está en datos/estado.json')
    v = Vigilante(sys.argv[1:])
    try:
        sys.exit(v.vigilar())
    except KeyboardInterrupt:
        v._cerrar()
        v.decir('parado a mano. Repite la misma orden para seguir por donde iba.')
        v.estado('parado a mano')
        sys.exit(130)
