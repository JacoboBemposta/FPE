"""Redacta con Claude Code y la suscripción del usuario, sin claves de API. Cada petición es una conversación nueva."""
import datetime
import json
import os
import pathlib
import re
import shutil
import subprocess
import tempfile
import time

AQUI = pathlib.Path(__file__).parent
CLAUDE = shutil.which('claude')
MODELO = os.environ.get('AGENTES_CLAUDE', 'haiku')
# Fin de la promoción de doble consumo (3 ene 2027, 16:00 en California). Desde entonces no empieza ninguna unidad con Claude hasta decidir qué redactor conviene.
HASTA = os.environ.get('AGENTES_CLAUDE_HASTA', '2027-01-04T01:00+01:00')
VIGENTE = AQUI / 'vigente.txt'
GASTO = AQUI / 'datos' / 'gasto.jsonl'  # tiempo y consumo de cada petición
# Sin las variables de otra sesión ni claves de API: así solo puede gastar lo que incluye la suscripción
ENTORNO = {k: v for k, v in os.environ.items() if not k.startswith(('ANTHROPIC_', 'CLAUDE'))}
LIMITE = re.compile(r'(hit|reached|exceeded) your .*limit|usage limit|limit reached|out of (?:extra )?usage|resets? (?:at |\w{3} )?\d', re.I)


class Agotado(Exception):
    """Se ha acabado el consumo de la suscripción y hay otro modelo que puede seguir."""


def falta():
    if not CLAUDE:
        return 'no está instalado Claude Code'
    if HASTA and datetime.datetime.now(datetime.timezone.utc) >= datetime.datetime.fromisoformat(HASTA):
        return f'la promoción de Claude acabó ({HASTA}): decide el redactor y cambia AGENTES_CLAUDE_HASTA'
    return ''


def _llamar(sistema, pedido, esquema):
    with tempfile.TemporaryDirectory() as vacio:  # carpeta vacía: no lee instrucciones ni archivos de ningún proyecto
        instrucciones = pathlib.Path(vacio) / 'sistema.txt'
        instrucciones.write_text(sistema or 'Responde en español de España, solo con lo que se pide.', encoding='utf-8')
        r = subprocess.run([CLAUDE, '-p', '--model', MODELO, '--effort', 'medium', '--output-format', 'json', '--tools', '', '--strict-mcp-config',
                            '--setting-sources', '', '--no-session-persistence', '--system-prompt-file', str(instrucciones), '--json-schema', json.dumps(esquema)],
                           input=pedido, capture_output=True, text=True, encoding='utf-8', cwd=vacio, env=ENTORNO, timeout=900)
    try:
        d = json.loads(r.stdout)
        return d if isinstance(d, dict) else d[-1]
    except (ValueError, IndexError):
        return {'is_error': True, 'result': (r.stdout + r.stderr)[-500:]}


def conversar(mensajes, esquema, latido=lambda: None, releva=False):
    """Respuesta que cumple el esquema, o None si no la da en tres intentos. Si se agota el consumo, espera a que se renueve."""
    sistema = '\n\n'.join(m['content'] for m in mensajes if m['role'] == 'system')
    if VIGENTE.exists(): sistema += '\n\n' + VIGENTE.read_text(encoding='utf-8')  # datos legales comprobados por el revisor
    *previos, ultimo = [m for m in mensajes if m['role'] != 'system']
    marca = {'user': 'encargo', 'assistant': 'escrito'}
    previo = ''.join(f"<{marca[m['role']]}>\n{m['content']}\n</{marca[m['role']]}>\n" for m in previos)
    pedido = (f'Esto es lo que ya has escrito de este tema. Tenlo en cuenta para no repetirte:\n{previo}\n---\n' if previo else '') + ultimo['content']
    fallos = 0
    while fallos < 3:
        try:
            d = _llamar(sistema, pedido, esquema)
        except subprocess.TimeoutExpired:
            d = {'is_error': True, 'result': 'sin respuesta en 15 minutos'}
        latido()
        GASTO.parent.mkdir(exist_ok=True)
        with open(GASTO, 'a', encoding='utf-8') as g:
            g.write(json.dumps({'hora': time.time(), **{k: d.get(k) for k in ('is_error', 'duration_ms', 'num_turns', 'total_cost_usd', 'usage')}}) + '\n')
        if not d.get('is_error') and isinstance(d.get('structured_output'), dict):
            return d['structured_output']
        texto = str(d.get('result'))[:300]
        if d.get('is_error') and LIMITE.search(texto):
            if releva:
                raise Agotado(texto)
            print(f'      Consumo agotado: {texto}. Se vuelve a intentar cada 10 minutos hasta que se renueve', flush=True)
            time.sleep(600)
            continue
        fallos += 1
        print(f'      Fallo {fallos} de Claude: {texto}', flush=True)
        time.sleep(20 * fallos)
    return None
