"""Llamada al modelo local (Ollama). Cambiar aquí para usar otro modelo o una API."""
import json
import os
import pathlib
import time
import traceback

import requests

# Medido con el tema 5 (dic. 2026), cruzando los dos modelos: Qwen 4 redacta con menos errores y ejercicios más sólidos, y como
# revisor vio invenciones que a Gemma (gemma4:26b-a4b-it-qat) se le escaparon, en la mitad de tiempo o menos.
MODELO = os.environ.get('AGENTES_MODELO', 'qwen4:35b-a3b')  # redacta
BUSCADOR = os.environ.get('AGENTES_BUSCADOR', 'qwen4:35b-a3b')  # busca errores y opina
REVISOR = os.environ.get('AGENTES_REVISOR', 'qwen4:35b-a3b')  # también busca, y decide qué se corrige
REVISION = os.environ.get('AGENTES_REVISION', '1') == '1'  # con 0, los modelos no revisan el manual: lo hace después otra persona o agente
COBERTURA = os.environ.get('AGENTES_COBERTURA', '1') == '1'  # con 0, tampoco comprueban al terminar cada tema que esté todo el programa del BOE
PIENSA = os.environ.get('AGENTES_PIENSA', '1') == '1'  # el revisor razona antes de contestar: más lento
URL = os.environ.get('AGENTES_OLLAMA', 'http://127.0.0.1:11434')
REMOTO = os.environ.get('AGENTES_REMOTO', '0') == '1'  # el modelo está en otro equipo, que puede apagarse: se espera a que vuelva


CONTEXTO_MAXIMO = 32768  # con más, el modelo no cabe bien en la memoria de este PC
CARACTERES_POR_TOKEN = 2.6  # por lo bajo, para que la estimación se pase y no se quede corta


class SinRespuesta(Exception):
    pass


class NoCabe(SinRespuesta):
    """La consulta no cabe en el contexto. Ollama recortaría el principio sin avisar, así que no se envía."""


# Lo que puede fallar al tratar UNA respuesta. Se marca esa parte y se sigue: un ejercicio raro no debe parar el manual entero.
FALLO = (SinRespuesta, LookupError, ValueError, TypeError, AttributeError)
LATIDO = pathlib.Path(__file__).parent / 'datos' / 'latido'


def anotar(e, donde):
    """Deja constancia de un fallo del programa, no de una simple falta de respuesta."""
    if not isinstance(e, SinRespuesta):
        t = traceback.extract_tb(e.__traceback__)[-1]
        print(f'      FALLO AISLADO en {donde}: {type(e).__name__}: {e} ({pathlib.Path(t.filename).name}:{t.lineno}). Queda sin revisar y se sigue.', flush=True)


def espacio(mensajes, contexto, respuesta):
    """Contexto que necesita la consulta con su respuesta: el pedido o, si no llega, el máximo."""
    hace_falta = int(sum(len(m['content']) for m in mensajes) / CARACTERES_POR_TOKEN) + 50 * len(mensajes) + respuesta
    if hace_falta <= contexto:
        return contexto
    if hace_falta <= CONTEXTO_MAXIMO:
        return CONTEXTO_MAXIMO
    raise NoCabe(f'La consulta no cabe: necesita unos {hace_falta} tokens y el máximo es {CONTEXTO_MAXIMO}.')


def falta():
    """Qué impide usar el modelo: vacío si responde y están descargados los que hacen falta."""
    try:
        hay = {m['name'] for m in requests.get(URL + '/api/tags', timeout=15).json()['models']}
    except (requests.RequestException, KeyError, ValueError):
        return 'no responde'
    faltan = {MODELO, BUSCADOR, REVISOR} - hay
    return f"falta descargar el modelo {', '.join(sorted(faltan))} (ollama pull)" if faltan else ''


def esperar(cada=30):
    """Con el modelo en otro equipo: espera lo que haga falta, sin dar nada por fallido. Devuelve si ha tenido que esperar."""
    if falta() != 'no responde':
        return False
    print('      Esperando al PC del modelo: está apagado o sin conexión', flush=True)
    while falta() == 'no responde':
        LATIDO.parent.mkdir(exist_ok=True)
        LATIDO.touch()  # está esperando, no colgado
        time.sleep(cada)
    print('      El PC del modelo ha vuelto: se sigue', flush=True)
    return True


def _pedir(ruta, cuerpo, intentos=5):
    """Un corte puntual de Ollama no debe tirar horas de trabajo: se espera y se repite la petición."""
    n = 0
    while True:
        n += 1
        try:
            r = requests.post(URL + ruta, timeout=600, json=cuerpo)
            r.raise_for_status()
            datos = r.json()
            LATIDO.parent.mkdir(exist_ok=True)
            LATIDO.touch()  # el vigilante sabe así que el trabajo avanza
            return datos
        except requests.RequestException as e:
            pasajero = e.response is None or e.response.status_code >= 500
            if REMOTO and pasajero and esperar():
                n = 0  # un equipo apagado no gasta intentos
                continue
            if n == intentos or not pasajero:
                raise
            print(f'      Ollama no responde ({type(e).__name__}); intento {n + 1} de {intentos} en {20 * n} s', flush=True)
            time.sleep(20 * n)


def _leer(texto):
    try:
        return json.loads(texto)
    except json.JSONDecodeError as e:
        raise SinRespuesta('El modelo ha devuelto una respuesta cortada o vacía.') from e


def conversar_json(mensajes, esquema, contexto=16384, maximo=4000, temperatura=0.3, modelo=None, piensa=False):
    """Respuesta que cumple el esquema JSON. El bloque think vacío evita que qwen3 gaste el cupo razonando."""
    modelo = modelo or MODELO
    if piensa:  # a veces da vueltas hasta agotar el cupo: entonces se repite sin razonar
        try:
            return _conversar(mensajes, esquema, contexto, maximo, temperatura, modelo, True)
        except NoCabe:
            raise
        except SinRespuesta:
            pass
    return _conversar(mensajes, esquema, contexto, maximo, temperatura, modelo, False)


def _conversar(mensajes, esquema, contexto, maximo, temperatura, modelo, piensa):
    respuesta = maximo + 3000 * piensa
    opciones = {'num_ctx': espacio(mensajes, contexto, respuesta), 'num_predict': respuesta, 'temperature': temperatura}
    if not modelo.startswith('qwen3:'):
        r = _pedir('/api/chat', {'model': modelo, 'messages': mensajes, 'stream': False, 'think': piensa,
                                 'format': esquema, 'keep_alive': '5m', 'options': opciones})
        return _leer(r['message']['content'])
    texto = ''.join(f"<|im_start|>{m['role']}\n{m['content']}<|im_end|>\n" for m in mensajes)
    r = _pedir('/api/generate', {
        'model': modelo, 'raw': True, 'stream': False, 'format': esquema, 'keep_alive': '5m',
        'prompt': texto + '<|im_start|>assistant\n<think>\n\n</think>\n\n',
        'options': {**opciones, 'stop': ['<|im_end|>']}})
    return _leer(r['response'])


def preguntar_json(instruccion, esquema, contexto=16384):
    return conversar_json([{'role': 'user', 'content': instruccion}], esquema, contexto, 600, 0)
