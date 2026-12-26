"""Corrector gramatical sin IA: LanguageTool, gratuito y en local (no envía textos fuera)."""
import difflib
import json
import pathlib
import re
import subprocess
import tempfile

import controles

RAIZ = pathlib.Path(__file__).parent / 'herramientas'


def _programas():
    java = next(iter(RAIZ.glob('java/*/bin/java.exe')), None)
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


SEGURAS = {'Y_E_O_U', 'A_PARTICIPIO'}
SIN_TILDE = {'guión', 'fué', 'fuí', 'dió', 'vió'}
MUESTRA = re.compile(r'(?:en lugar de|en vez de|y no|sin separar)\s+\S*\s*$', re.I)


def _segura(a, texto):
    """Solo faltas claras. Los nombres de teclas, las muestras entre comillas y los errores puestos como ejemplo no se tocan."""
    antes, despues = texto[:a['inicio']], texto[a['fin']:]
    if a['mal'].lower() in SIN_TILDE and a['propuestas'] and not controles.en_muestra(texto, a['inicio'], a['fin']):
        return True
    if not a['propuestas'] or controles.en_muestra(texto, a['inicio'], a['fin']) or MUESTRA.search(antes) or antes[-1:] in '"\'«“[-' and antes or despues[:1] in '"\'»”]-' and despues:
        return False
    if a['regla'] in SEGURAS:
        return True
    mal, bien = a['mal'], a['propuestas'][0]
    cambios = [x for x in difflib.SequenceMatcher(None, mal, bien, autojunk=False).get_opcodes() if x[0] != 'equal']
    return (a['regla'] == 'MORFOLOGIK_RULE_ES' and mal.isalpha() and mal.islower() and len(mal) >= 6 and bien.isalpha() and bien.islower()
            and max(sum(b - a for _, a, b, _, _ in cambios), sum(d - c for _, _, _, c, d in cambios)) <= 1)  # una sola letra


def corregir(sitios):
    """Corrige en su sitio las faltas seguras. `sitios`: [(sección, contenedor, clave)]. Devuelve los cambios."""
    textos, cambios = [c[k] for _, c, k in sitios], []
    for a in reversed(avisos(textos) if textos else []):  # de atrás adelante, para no mover las posiciones
        seccion, c, k = sitios[a['n']]
        t = c[k]
        if t[a['inicio']:a['fin']] == a['mal'] and _segura(a, textos[a['n']]):
            i, f = max(0, a['inicio'] - 40), a['fin'] + 40
            i = t.find(' ', i) + 1 if i else 0
            nuevo = t[:a['inicio']] + a['propuestas'][0] + t[a['fin']:]
            cola = t[a['fin']:f].rsplit(' ', 1)[0] if f < len(t) else t[a['fin']:]
            c[k] = nuevo
            cambios.append({'seccion': seccion, 'antes': t[i:a['fin']] + cola, 'despues': t[i:a['inicio']] + a['propuestas'][0] + cola,
                            'motivo': f"Corrector gramatical: {a['mensaje']}"})
    return cambios[::-1]
