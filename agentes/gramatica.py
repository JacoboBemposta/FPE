"""Corrector gramatical sin IA: LanguageTool, gratuito y en local (no envía textos fuera)."""
import difflib
import json
import pathlib
import re
import shutil
import subprocess
import tempfile

import controles

RAIZ = pathlib.Path(__file__).parent / 'herramientas'


def _programas():
    java = next(iter(RAIZ.glob('java/*/bin/java.exe')), None) or shutil.which('java')
    jar = next(iter(RAIZ.glob('languagetool/*/languagetool-commandline.jar')), None)
    return java, jar


def disponible():
    return all(_programas())


def avisos(textos):
    """[{n, inicio, fin, mal, propuestas, regla, categoria, mensaje}] de una lista de textos."""
    java, jar = _programas()
    with tempfile.TemporaryDirectory() as d:
        f = pathlib.Path(d) / 'textos.txt'
        junto, inicios = '', []
        for t in textos:
            inicios.append(len(junto.encode('utf-16-le')) // 2)
            junto += t.replace('\n', ' ') + '\n\n'
        f.write_bytes(junto.encode('utf-8'))
        p = subprocess.run([str(java), '-Xmx1g', '-Dfile.encoding=UTF-8', '-Dstdout.encoding=UTF-8', '-jar', str(jar), '-l', 'es', '-c', 'utf-8', '--json', str(f)],
                           capture_output=True, timeout=120, cwd=jar.parent)
    salida = p.stdout.decode('utf-8')
    if p.returncode or '{' not in salida:
        raise RuntimeError('LanguageTool ha fallado: ' + p.stderr.decode('utf-8', 'replace')[-300:])
    lista = []
    for m in json.loads(salida[salida.index('{'):])['matches']:
        n = max(i for i, x in enumerate(inicios) if x <= m['offset'])
        a = m['offset'] - inicios[n]
        lista.append({'n': n, 'inicio': a, 'fin': a + m['length'], 'mal': textos[n][a:a + m['length']],
                      'propuestas': [r['value'] for r in m['replacements'][:5]], 'regla': m['rule']['id'],
                      'categoria': m['rule']['category']['id'], 'mensaje': m['message']})
    return lista



def palabras_raras(texto):
    """Palabras que el diccionario no conoce."""
    return {a['mal'].lower() for a in avisos([texto]) if a['regla'] == 'MORFOLOGIK_RULE_ES'}


SEGURAS = {'Y_E_O_U'}  # «y incidencias»: no cambia el significado
SIN_TILDE = {'guión', 'fué', 'fuí', 'dió', 'vió'}
MUESTRA = re.compile(r'(?:en lugar de|en vez de|y no|sin separar)\s+\S*\s*$', re.I)


def _clase(a, texto):
    """'cambia' las faltas claras, 'avisa' de las palabras que el diccionario no conoce y None para el resto.

    Una palabra desconocida nunca se sustituye: puede ser correcta («remitos», «dictante») y la propuesta, otra cosa («remotos», «distante»).
    """
    if controles.en_muestra(texto, a['inicio'], a['fin']):
        return None
    if a['mal'].lower() in SIN_TILDE and a['propuestas']:
        return 'cambia'
    antes, despues = texto[:a['inicio']], texto[a['fin']:]
    if MUESTRA.search(antes) or antes[-1:] in '"\'«“[-' and antes or despues[:1] in '"\'»”]-' and despues:
        return None
    if a['regla'] in SEGURAS and a['propuestas']:
        return 'cambia'
    return 'avisa' if a['regla'] == 'MORFOLOGIK_RULE_ES' and a['mal'].isalpha() and a['mal'][1:].islower() and len(a['mal']) >= 5 and (a['mal'].islower() or re.search(r'(?:^|[.!?:]\s+)$', antes) or a['mal'].lower().endswith(('ías', 'aste', 'emos'))) else None


def corregir(sitios):
    """Corrige en su sitio las faltas claras. `sitios`: [(sección, contenedor, clave)]. Devuelve (cambios, avisos)."""
    textos, cambios, senaladas = [c[k] for _, c, k in sitios], [], {}
    for a in reversed(avisos(textos) if textos else []):  # de atrás adelante, para no mover las posiciones
        seccion, c, k = sitios[a['n']]
        t, clase = c[k], _clase(a, textos[a['n']])
        if t[a['inicio']:a['fin']] != a['mal'] or not clase:
            continue
        if clase == 'avisa':
            senaladas[a['mal'].lower()] = {'seccion': seccion, 'antes': a['mal'], 'despues': 'sin propuesta', 'propone': 'diccionario',
                                           'motivo': f"El diccionario no conoce la palabra «{a['mal']}». Puede ser correcta: compruébala."}
            continue
        i, f = max(0, a['inicio'] - 40), a['fin'] + 40
        i = t.find(' ', i) + 1 if i else 0
        cola = t[a['fin']:f].rsplit(' ', 1)[0] if f < len(t) else t[a['fin']:]
        c[k] = t[:a['inicio']] + a['propuestas'][0] + t[a['fin']:]
        cambios.append({'seccion': seccion, 'antes': t[i:a['fin']] + cola, 'despues': t[i:a['inicio']] + a['propuestas'][0] + cola,
                        'motivo': f"Corrector gramatical: {a['mensaje']}"})
    return cambios[::-1], list(senaladas.values())[::-1]
