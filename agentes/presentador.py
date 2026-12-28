"""Presentador: convierte UN tema ya revisado en diapositivas y desaparece, igual que los redactores.

Solo ve el texto del manual. El programa comprueba que no añada cifras ni ideas que no estén en él.
"""
import re
import unicodedata

import controles
import diapositivas
import modelo
import textos
from redactor import peninsular

TXT = {'type': 'string'}
ELEMENTO = {'type': 'object', 'required': ['icono', 'titulo', 'texto'], 'properties': {
    'icono': {'type': 'string', 'enum': diapositivas.ICONOS}, 'titulo': TXT, 'texto': TXT}}
CUANTOS = {'tarjetas': (2, 4), 'pasos': (3, 5), 'tabla': (3, 5), 'bien_mal': (2, 2), 'destacado': (1, 1)}
DIAPOSITIVA = {'type': 'object', 'required': ['tipo', 'titulo', 'entrada', 'elementos', 'cierre'], 'properties': {
    'tipo': {'type': 'string', 'enum': list(CUANTOS)}, 'titulo': TXT, 'entrada': TXT,
    'elementos': {'type': 'array', 'minItems': 1, 'maxItems': 5, 'items': ELEMENTO}, 'cierre': TXT}}
CASO = {'type': 'object', 'required': ['titulo', 'situacion', 'hay_problema', 'problema', 'accion', 'resultado'],
        'properties': {k: {'type': 'boolean'} if k == 'hay_problema' else TXT for k in ('titulo', 'situacion', 'hay_problema', 'problema', 'accion', 'resultado')}}
RARO = re.compile(r'[\u0400-\u04ff\u0600-\u06ff\u3040-\u30ff\u4e00-\u9fff]|\*\*|^#')


# El modelo elige iconos raros a menudo, así que el icono lo ponen estas palabras, por orden.
PISTAS = [(re.compile(p, re.I), i) for p, i in (
    (r'contraseñ', 'contrasena'), (r'copia de seguridad|respaldo', 'nube'), (r'confidencial|proteg|protecci', 'proteccion'), (r'bajo llave|bloque|cifrad|permisos', 'candado'),
    (r'destru|eliminar|suprim|supresi', 'papelera'), (r'agudas|llanas|esdrújul|acentu', 'ortografia'), (r'paréntesis|comillas|punto y coma|dos puntos|^punto$|interrogaci', 'cita'), (r'voz|audio|dictad|escuch', 'auriculares'), (r'papel\b', 'corregir_documento'), (r'buscar', 'buscar'), (r'intercambi|transpos|cambio de orden', 'intercambio'),
    (r'total|suma|cálculo|calcular', 'calculadora'), (r'tilde|ortogr|mayúscula', 'ortografia'), (r'abreviatura|sigla|letra|palabra', 'letras'), (r'símbolo|cifra|número|decimal', 'numero'),
    (r'dos personas|equipo|compañer|cruzada', 'equipo'), (r'responsable|encargad', 'responsable'), (r'otra persona|ojo', 'ver'), (r'compar|cotej|verific|comprob', 'comprobar'),
    (r'base de datos', 'base_de_datos'), (r'carpeta|gestor documental', 'carpeta'), (r'guardar|almacen|registr', 'guardar'), (r'nombre|título', 'documento'), (r'indicador|medir|medici', 'indicador'),
    (r'objetivo|meta\b', 'objetivo'), (r'mejora', 'mejora'), (r'calidad', 'calidad'), (r'plazo|tiempo|minuto|inmediat', 'reloj'), (r'postura|espalda|silla|asiento', 'asiento'), (r'salud|lesi|fatiga', 'salud'),
    (r'teclado|tecla|dedo', 'teclado'), (r'pantalla|monitor', 'pantalla'), (r'validaci|configur|formato', 'ajustes'), (r'ley\b|norma|regla|sanci', 'norma'), (r'error|fallo|dud|riesgo|ilegible', 'aviso'),
    (r'corregir|correcci|modific|escrib', 'lapiz'), (r'frase|oraci|puntuaci|coma\b', 'cita'), (r'document', 'documentos'), (r'organiz|plan', 'plan'))]


NEUTRO = 'punto'  # cuando ninguna palabra justifica un icono; es el único que se puede repetir


def poner_iconos(elementos):
    """Un icono que tenga que ver con cada elemento, sin repetir en la misma diapositiva; si no lo hay, uno neutro."""
    usados = set()
    for x in elementos:
        opciones = [i for t in (x['titulo'], x['texto']) for p, i in PISTAS if p.search(t)] + [NEUTRO]
        x['icono'] = next(i for i in opciones if i not in usados or i == NEUTRO)
        usados.add(x['icono'])


def _raices(t):
    """Palabras largas sin tildes y sin terminación, para comparar un resumen con su texto."""
    t = ''.join(c for c in unicodedata.normalize('NFD', t.lower()) if not unicodedata.combining(c))
    return {p[:5] for p in re.findall(r'[a-z]{5,}', t)}


def ajeno(frase, fuente):
    """Motivo por el que la frase no sale de la fuente, o vacío."""
    cifras = set(re.findall(r'\d+(?:[.,]\d+)*', frase)) - set(re.findall(r'\d+(?:[.,]\d+)*', fuente))
    if cifras:
        return f"la cifra {', '.join(sorted(cifras))} no está en el texto"
    r = _raices(frase)
    fuera = r - _raices(fuente)
    return 'dice cosas que no están en el texto' if len(fuera) > max(2, 0.45 * len(r)) else ''


def pegas(d, fuente, titulos=()):
    """Defectos de una diapositiva."""
    e, m = d['elementos'], []
    minimo, maximo = CUANTOS[d['tipo']]
    if not minimo <= len(e) <= maximo:
        m.append(f"es de tipo {d['tipo']} y necesita de {minimo} a {maximo} elementos")
    largos = [('titulo', d['titulo'], 9), ('entrada', d['entrada'], 26), ('cierre', d['cierre'], 26)]
    largos += [x for y in e for x in (('titulo de elemento', y['titulo'], 8), ('texto', y['texto'], 40 if d['tipo'] == 'destacado' else 20 if len(e) > 3 and d['tipo'] in ('pasos', 'tabla') else 28))]
    m += [f'{campo} demasiado largo: «{t[:50]}…»' for campo, t, tope in largos if len(t.split()) > tope]
    if not d['titulo'].strip() or any(not x['texto'].strip() for x in e):
        m.append('tiene campos vacíos')
    frases = [d['entrada'], d['cierre'], *(f"{x['titulo']}. {x['texto']}" for x in e)]
    m += [f'«{f[:70]}»: {por}' for f in frases if f and (por := ajeno(f, fuente))]
    todo = ' '.join([d['titulo'], *frases])
    if m2 := re.search(r'\b(\w+) \1\b', d['titulo'], re.I):
        m.append(f'el título repite «{m2[1]}»; pon entre comillas las palabras que se usan como ejemplo')
    if RARO.search(todo) or controles.en_ingles(todo):
        m.append('contiene palabras en otro idioma o markdown')
    if d['titulo'].strip().lower() in titulos:
        m.append(f"el título «{d['titulo']}» ya se ha usado")
    if len({x['texto'].strip().lower() for x in e}) < len(e):
        m.append('repite un elemento')
    return m


def sin_recoger(elementos, hechas):
    """Elementos de las listas del manual que no aparecen en ninguna diapositiva."""
    dichos = [_raices(f"{x['titulo']} {x['texto']}") for d in hechas for x in d['elementos']] + [_raices(f"{d['titulo']} {d['entrada']} {d['cierre']}") for d in hechas]
    return [e for e in elementos if (r := _raices(re.sub(r'\ba (realizar|usar|utilizar)\b', '', e))) and max((len(r & q) for q in dichos), default=0) < (0.4 if len(r) > 2 else 0.6) * len(r)]


def partes(puntos):
    """El BOE a veces junta dos puntos en una línea («Signos de puntuación. División de palabras»): se comprueban por separado."""
    return {q.strip(' .'): t for p, t in puntos.items() for q in re.split(r'\.\s+(?=[A-ZÁÉÍÓÚÑ])', p) if q.strip(' .')}


def _plano(bloques):
    return '\n'.join('\n'.join([b['texto'], *(f'- {e}' for e in b['elementos'])]) for b in bloques).strip()


def sin_dudas(texto, dudas):
    """Quita las frases que el revisor dejó en duda: no se proyectan en clase."""
    for d in dudas:
        texto = texto.replace(d['antes'], '')
    return re.sub(r'[ \t]{2,}', ' ', texto).strip()


class Presentador:
    def __init__(self, contexto, tema):
        self.nombre = 'Presentador'
        self.memoria = [{'role': 'system', 'content': textos.instruccion('presentador', contexto=f'{contexto} Tema «{tema}».')}]
        self.titulos, self.avisos = [], []

    def __enter__(self):
        return self

    def __exit__(self, *_):
        self.memoria = None

    def _pedir(self, texto, esquema):
        return modelo.conversar_json([*self.memoria, {'role': 'user', 'content': texto}], esquema, maximo=3000)

    def resumir(self, apartado, puntos, texto, obligadas=()):
        """De una a tres diapositivas con lo esencial de un apartado. `puntos`: {epígrafe del programa: su texto}, tienen que salir todos."""
        puntos = partes(puntos)
        palabras, punto, elementos = len(texto.split()), '', [*puntos, *obligadas]
        n = max(1 if palabras < 450 else 2 if palabras < 900 else 3, -(-len(puntos) // 3))
        esquema = {'type': 'object', 'required': ['diapositivas'], 'properties': {'diapositivas': {'type': 'array', 'minItems': n, 'maxItems': n, 'items': DIAPOSITIVA}}}
        pedido = (f"Apartado «{apartado}». Prepara {n} diapositiva{'s' if n > 1 else ''} con lo esencial de este texto: solo las ideas que el alumno tiene que recordar."
                  + (f" Tienen que salir, con su nombre, todos estos puntos: {'; '.join(puntos)}. Reparte los puntos entre las diapositivas." if puntos else '')
                  + (f" Títulos ya usados, no los repitas: {'; '.join(self.titulos)}." if self.titulos else '') + f'\n\nTEXTO:\n{texto}')
        buenas, malas, faltan, intentos, aviso = [], [], [], 0, ''
        for _ in range(3):
            try:
                r = self._pedir(pedido + aviso, esquema)['diapositivas']
            except modelo.SinRespuesta:
                continue
            for d in r:
                for k in ('titulo', 'entrada', 'cierre'):
                    d[k] = peninsular(d[k])
                d['titulo'] = d['titulo'].rstrip('.')
                for x in d['elementos']:
                    x['titulo'], x['texto'] = peninsular(x['titulo']).rstrip('.:'), peninsular(x['texto'])
            for d in r:  # la entrada y el cierre son opcionales: mejor sin ellos que perder la diapositiva
                for k in ('entrada', 'cierre'):
                    if ajeno(d[k], f'{apartado} {punto} {texto}'):
                        d[k] = ''
            for d in r:
                poner_iconos(d['elementos'])
            juicio = [(d, pegas(d, f'{apartado} {punto} {texto}', [t.lower() for t in self.titulos])) for d in r]
            bien = [d for d, p in juicio if not p]
            fuera = sin_recoger(elementos, bien)
            if (len(bien), -len(fuera)) > (len(buenas), -len(faltan)) or not intentos:
                buenas, malas, faltan = bien, [(d, p) for d, p in juicio if p], fuera
            intentos += 1
            if len(bien) == len(r) and not fuera:
                break
            aviso = '\n\nTu versión anterior se ha rechazado: ' + '; '.join(f"«{d['titulo']}»: {', '.join(p)}" for d, p in juicio if p)[:900] + (' Faltan estos elementos de la lista: ' + ' / '.join(fuera)[:600] if fuera else '') + '. Hazlas de nuevo todas.'
        if malas and not buenas:  # antes que dejar el epígrafe sin diapositiva, va la mejor con un aviso en las notas
            d, p = min(malas, key=lambda x: len(x[1]))
            buenas, malas = [{**d, 'pegas': p}], []
            self.avisos.append(f"«{d['titulo']}» lleva aviso: {'; '.join(p)[:160]}")
        elif malas:
            self.avisos.append('descartadas: ' + ' / '.join(f"«{d['titulo']}» ({'; '.join(p)[:120]})" for d, p in malas))
        if faltan and buenas:
            faltan = self._anadir(faltan, buenas, elementos, f'{apartado} {punto} {texto}', puntos)
        if faltan:
            self.avisos.append(f'{apartado}: sin recoger ' + ' / '.join(f[:60] for f in faltan))
        self.titulos += [d['titulo'] for d in buenas]
        return buenas

    def _anadir(self, faltan, buenas, elementos, fuente, puntos):
        """Añade los elementos de la lista que se quedaron fuera. Devuelve los que siguen faltando."""
        n = len(faltan)
        esquema = {'type': 'object', 'required': ['elementos'], 'properties': {'elementos': {'type': 'array', 'minItems': n, 'maxItems': n, 'items': ELEMENTO}}}
        pedido = 'Resume cada uno de estos elementos para una diapositiva, uno a uno y en el mismo orden: "titulo" de 1 a 5 palabras y "texto" de 6 a 14 palabras.\n\n' + '\n'.join(f"- {e}{': ' + puntos[e][:900] if e in puntos else ''}" for e in faltan)
        try:
            nuevos = self._pedir(pedido, esquema)['elementos']
        except modelo.SinRespuesta:
            return faltan
        for x in nuevos:
            x['titulo'], x['texto'] = peninsular(x['titulo']).rstrip('.:'), peninsular(x['texto'])
        # Van en la diapositiva que ya recoge más elementos de esa lista, si caben; si no, en una nueva justo después.
        def comunes(d):
            return len(elementos) - len(sin_recoger(elementos, [d]))
        d = max(buenas, key=comunes)
        candidata = {**d, 'elementos': [*d['elementos'], *nuevos], 'cierre': ''}
        if d['tipo'] not in ('tarjetas', 'pasos', 'tabla') or len(candidata['elementos']) > CUANTOS[d['tipo']][1]:
            candidata = {'tipo': 'destacado' if n == 1 else 'tarjetas' if n <= 4 else 'tabla', 'titulo': f"{d['titulo']}: además", 'entrada': '', 'elementos': nuevos, 'cierre': ''}
        poner_iconos(candidata['elementos'])
        if pegas(candidata, fuente) or len(sin_recoger(faltan, [candidata])) == n:
            return faltan
        i = next(i for i, b in enumerate(buenas) if b is d)
        buenas[i:i + 1] = [candidata] if candidata['titulo'] == d['titulo'] else [d, candidata]
        return sin_recoger(elementos, buenas)

    def resumir_caso(self, texto):
        """El ejemplo del apartado: situación, problema, acción y resultado."""
        pedido = ('Resume este ejemplo en una diapositiva. "titulo": de 2 a 7 palabras. "situacion": quién y qué hace, 25 palabras como máximo. '
                  f'"hay_problema": si en el ejemplo algo falla o se complica. "problema": eso que falla o, si no falla nada, la tarea que hay que hacer. "problema", "accion" y "resultado": 25 palabras como máximo cada uno.\n\nEJEMPLO:\n{texto}')
        aviso = ''
        for _ in range(2):
            try:
                c = {k: peninsular(v) if isinstance(v, str) else v for k, v in self._pedir(pedido + aviso, CASO).items()}
            except modelo.SinRespuesta:
                continue
            partes = [c[k] for k in ('situacion', 'problema', 'accion', 'resultado')]
            mal = [f'«{p[:60]}»: {por}' for p in partes if (por := ajeno(p, texto))] + [f'«{p[:40]}…» es largo' for p in partes if len(p.split()) > 34]
            if not all(partes):
                mal.append('hay partes vacías')
            if not mal:
                return {'tipo': 'caso', **c, 'titulo': c['titulo'].rstrip('.')}
            aviso = f"\n\nTu versión anterior se ha rechazado: {'; '.join(mal)}. Hazla de nuevo."
        self.avisos.append('ejemplo sin diapositiva: ' + '; '.join(mal if aviso else ['sin respuesta'])[:160])
        return None

    def presentar(self, n, tema, h, obligadas=()):
        """Todas las diapositivas del tema `n` (número visible), en orden. `obligadas`: frases del docente que no se pueden perder."""
        revision = h.get('revision', {})
        dudas = revision.get('dudas', [])
        salida = [{'tipo': 'portada', 'tema': n, 'titulo': tema['titulo']},
                  {'tipo': 'indice', 'titulo': 'Qué vamos a ver', 'apartados': [s['titulo'] or tema['titulo'] for s in h['subtemas']], 'notas': _plano(h['introduccion']['bloques'])}]
        con_ejemplo = False
        for k, s in enumerate(h['subtemas'], 1):
            codigo, titulo = f'{n}.{k}', s['titulo'] or tema['titulo']
            bloques = [*s['textos']['entrada'], *(b for p in s['textos']['puntos'] for b in p)]
            puntos = {p: sin_dudas(_plano(b), dudas) for p, b in zip(s['puntos'], s['textos']['puntos'])}
            entero = '\n\n'.join(x for x in (_plano(s['textos']['entrada']), *(f'{p}\n{_plano(b)}' for p, b in zip(s['puntos'], s['textos']['puntos']))) if x)
            for d in self.resumir(titulo, puntos, sin_dudas(entero, dudas), [f for b in bloques for f in obligadas if f in b['texto']]):
                salida.append({**d, 'apartado': codigo, 'notas': f'Manual, apartado {codigo}.\n\n{entero}'})
            ejemplo = _plano(s['ejemplo'])
            if ejemplo and not con_ejemplo and not any(d['antes'] in ejemplo for d in dudas) and (c := self.resumir_caso(ejemplo)):  # uno por tema; los demás, en el manual
                con_ejemplo = True
                salida.append({**c, 'apartado': codigo, 'notas': f'Manual, ejemplo del apartado {codigo}.\n\n{ejemplo}'})
            if r := self._practica(codigo, s, dudas):
                salida.append(r)
        return salida

    @staticmethod
    def _practica(codigo, s, dudas):
        """Una sola diapositiva por apartado: un ejercicio y una pregunta. Los demás se nombran en las notas."""
        def limpio(e):
            return not any(d['antes'] in x for d in dudas for x in (e['titulo'], e['situacion']))
        i = next((i for i, e in enumerate(s['ejercicios']) if limpio(e)), None)
        propuestas = any(e.get('tipo') == 'propuesta' for e in s['ejercicios'])
        que = 'Actividad' if propuestas else 'Ejercicio'
        retos = [{'etiqueta': 'Practica', 'titulo': s['ejercicios'][i]['titulo'], 'texto': s['ejercicios'][i]['situacion'], 'pie': f'Manual, apartado {codigo}, {que.lower()} {i + 1}'}] if i is not None else []
        if s['preguntas']:
            retos.append({'etiqueta': 'Reflexiona', 'titulo': '', 'texto': s['preguntas'][0], 'pie': f'Manual, apartado {codigo}, preguntas de reflexión'})
        otros = [f"- {que} {j + 1}: {e['titulo']}" for j, e in enumerate(s['ejercicios']) if j != i] + [f'- Pregunta: {p}' for p in s['preguntas'][1:]]
        return retos and {'tipo': 'retos', 'apartado': codigo, 'titulo': 'Practica y reflexiona', 'desde': 1, 'retos': retos,
                          'notas': (f'Es una propuesta: desarróllala según el nivel del grupo. En las orientaciones del final del manual está qué preparar y cómo adaptarla.' if propuestas else
                                    f'Los datos y las tareas están en el manual, apartado {codigo}; las soluciones, en el solucionario del final. Revísalas antes de usarlas en clase.')
                          + ('\n\nMás actividades de este apartado en el manual:\n' + '\n'.join(otros) if otros else '')}
