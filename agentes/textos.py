"""Lee las instrucciones de los agentes (instrucciones/*.md) y las fichas de datos comprobados (fichas/*.md)."""
import pathlib
import re

AQUI = pathlib.Path(__file__).parent


def instruccion(nombre, **datos):
    """Texto de instrucciones/<nombre>.md con los huecos {así} rellenos."""
    texto = (AQUI / 'instrucciones' / f'{nombre}.md').read_text(encoding='utf-8').rstrip('\n')
    return texto.format(**datos) if datos else texto


def fichas(grupo=''):
    """[(patrón, texto)] de las fichas de ese grupo, por orden de nombre de archivo."""
    salida = []
    for f in sorted((AQUI / 'fichas').glob('[0-9]*.md')):
        cabecera, texto = re.fullmatch(r'---\n(.*?)\n---\n(.*)', f.read_text(encoding='utf-8'), re.S).groups()
        datos = dict(re.split(r':\s*', x, maxsplit=1) for x in cabecera.split('\n'))
        if datos.get('grupo', '') == grupo:
            patron = next(v for k, v in datos.items() if k.startswith('cuando'))
            salida.append((re.compile(patron, re.I), texto.rstrip('\n')))
    return salida
