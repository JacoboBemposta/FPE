"""Llamada al modelo local (Ollama). Cambiar aquí para usar otro modelo o una API."""
import json
import os

import requests

# Medido con el tema 5 (dic. 2026), cruzando los dos modelos: Qwen 4 redacta con menos errores y ejercicios más sólidos, y como
# revisor vio invenciones que a Gemma (gemma4:26b-a4b-it-qat) se le escaparon, en la mitad de tiempo o menos.
MODELO = os.environ.get('AGENTES_MODELO', 'qwen4:35b-a3b')  # redacta
BUSCADOR = os.environ.get('AGENTES_BUSCADOR', 'qwen4:35b-a3b')  # busca errores y opina
REVISOR = os.environ.get('AGENTES_REVISOR', 'qwen4:35b-a3b')  # también busca, y decide qué se corrige
PIENSA = os.environ.get('AGENTES_PIENSA', '1') == '1'  # el revisor razona antes de contestar: más lento
URL = os.environ.get('AGENTES_OLLAMA', 'http://127.0.0.1:11434')


class SinRespuesta(Exception):
    pass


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
        except SinRespuesta:
            pass
    return _conversar(mensajes, esquema, contexto, maximo, temperatura, modelo, False)


def _conversar(mensajes, esquema, contexto, maximo, temperatura, modelo, piensa):
    opciones = {'num_ctx': contexto, 'num_predict': maximo + 3000 * piensa, 'temperature': temperatura}
    if not modelo.startswith('qwen3:'):
        r = requests.post(f'{URL}/api/chat', timeout=600, json={'model': modelo, 'messages': mensajes, 'stream': False, 'think': piensa,
                                                                'format': esquema, 'keep_alive': '5m', 'options': opciones})
        r.raise_for_status()
        return _leer(r.json()['message']['content'])
    texto = ''.join(f"<|im_start|>{m['role']}\n{m['content']}<|im_end|>\n" for m in mensajes)
    r = requests.post(f'{URL}/api/generate', timeout=600, json={
        'model': modelo, 'raw': True, 'stream': False, 'format': esquema, 'keep_alive': '5m',
        'prompt': texto + '<|im_start|>assistant\n<think>\n\n</think>\n\n',
        'options': {**opciones, 'stop': ['<|im_end|>']}})
    r.raise_for_status()
    return _leer(r.json()['response'])


def preguntar_json(instruccion, esquema, contexto=16384):
    return conversar_json([{'role': 'user', 'content': instruccion}], esquema, contexto, 600, 0)
