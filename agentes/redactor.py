"""Redactor_modulo / Redactor_unidad: escribe UN tema y desaparece.

Cada tema recibe un redactor nuevo. Su memoria (los subtemas que ya ha escrito) vive solo
dentro del bloque `with`; al salir se borra y el siguiente redactor empieza de cero.
"""
import json
import re

import modelo
import textos

BLOQUE = {'type': 'object', 'required': ['tipo', 'texto', 'elementos'], 'properties': {
    'tipo': {'type': 'string', 'enum': ['parrafo', 'lista', 'pasos', 'importante']},
    'texto': {'type': 'string'}, 'elementos': {'type': 'array', 'items': {'type': 'string'}}}}
BLOQUES = {'type': 'array', 'minItems': 1, 'items': BLOQUE}
TEXTOS = {'type': 'array', 'items': {'type': 'string'}}
TXT = {'type': 'string'}
LINEAS = {'type': 'object', 'required': ['titulo', 'situacion', 'lineas'], 'properties': {
    'titulo': TXT, 'situacion': TXT, 'lineas': {**TEXTOS, 'minItems': 8, 'maxItems': 8}}}
CASO = {'type': 'object', 'required': ['titulo', 'situacion', 'datos', 'tareas', 'solucion'], 'properties': {
    'titulo': TXT, 'situacion': TXT, 'datos': {**TEXTOS, 'minItems': 6, 'maxItems': 12},
    'tareas': {**TEXTOS, 'minItems': 2, 'maxItems': 4}, 'solucion': {**TEXTOS, 'minItems': 2, 'maxItems': 4}}}
PREGUNTAS = {'type': 'object', 'required': ['preguntas'], 'properties': {'preguntas': {**TEXTOS, 'minItems': 2, 'maxItems': 2}}}

REGLAS = textos.instruccion('redactor')

PENINSULAR = [(r'\bla computadora\b', 'el ordenador'), (r'\buna computadora\b', 'un ordenador'), (r'\bcomputador(a)?\b', 'ordenador'),
              (r'\bcomputador(a)?s\b', 'ordenadores'), (r'\bmouse\b', 'ratón'), (r'\bcelular\b', 'móvil'), (r'\bcelulares\b', 'móviles'),
              (r'\bconfiabilidad\b', 'fiabilidad'), (r'\bconfiables\b', 'fiables'), (r'\bconfiable\b', 'fiable'), (r'\breportar\b', 'comunicar'), (r'\breporte\b', 'informe'), (r'\breportes\b', 'informes'), (r'\bmonto\b', 'importe'), (r'\bmontos\b', 'importes')]


def peninsular(t):
    t = re.sub(r'^(?:text|texto|p[aá]rrafo)\s*:\s*', '', t.strip(), flags=re.I)
    for a, b in PENINSULAR:
        t = re.sub(a, lambda m: b[0].upper() + b[1:] if m[0][0].isupper() else b, t, flags=re.I)
    return re.sub(r'(?<=\d)%', ' %', t)


def _limpiar(bloques):
    for b in bloques:
        b['texto'], b['elementos'] = peninsular(b['texto']), [peninsular(e) for e in b['elementos']]
    return bloques


class Redactor:
    def __init__(self, nombre, encargo):
        self.nombre = nombre
        self.avisos, self.elementos = [], []
        self.memoria = [{'role': 'system', 'content': REGLAS.format(**encargo)}]

    def __enter__(self):
        return self

    def __exit__(self, *_):
        self.memoria = None

    def escribir(self, apartado, punto='', hermanos=(), con_puntos=False, propios=(), fuente='', aviso=''):
        """Redacta la explicación de un apartado o uno de sus puntos. Devuelve la lista de bloques."""
        if punto:
            pedido = f'Dentro del apartado «{apartado}», desarrolla solo este punto: «{punto}». Entre 130 y 220 palabras.'
            if hermanos:
                pedido += f' Los otros puntos del apartado se piden aparte, no los toques: {"; ".join(hermanos)}.'
        elif con_puntos:
            pedido = f'Escribe solo la entrada del apartado «{apartado}»: un párrafo, entre 40 y 80 palabras. Los puntos se pedirán después.'
        else:
            pedido = f'Redacta la explicación del apartado «{apartado}». Entre 280 y 420 palabras.'
        if propios:
            pedido += f'\nConceptos de este apartado: {"; ".join(propios)}.' + (' Trata solo los que correspondan a este punto.' if punto else '')
        esquema = {'type': 'object', 'required': ['bloques'], 'properties': {'bloques': BLOQUES}}
        return _limpiar(self._pedir(pedido, esquema, fuente, aviso)['bloques'])

    def completar(self, apartado, criterio, que_falta, fuente='', aviso=''):
        """Añade a un apartado ya escrito lo que exige un criterio oficial y no estaba."""
        pedido = (f'Al apartado «{apartado}» le falta algo del programa oficial: «{criterio}». En concreto: {que_falta}\n'
                  'Escribe solo el texto que hay que añadir, entre 60 y 150 palabras, para que el alumnado lo aprenda. '
                  'No repitas lo que ya está explicado ni nombres el programa oficial ni los criterios.')
        esquema = {'type': 'object', 'required': ['bloques'], 'properties': {'bloques': BLOQUES}}
        return _limpiar(self._pedir(pedido, esquema, fuente, aviso)['bloques'])

    def ejemplificar(self, apartado, lugar, persona, fuente='', aviso=''):
        """Un caso de trabajo concreto sobre lo que se acaba de explicar."""
        pedido = (f'Escribe el ejemplo del apartado «{apartado}», entre 90 y 150 palabras. Sucede en: {lugar}. Protagonista: {persona}. '
                  'Cuenta un caso concreto con una tarea y un problema: qué hace paso a paso aplicando lo explicado y qué consigue. '
                  'Con datos precisos que cuadren entre sí y solo los que hagan falta para el caso. Si hay pasos, escribe cada uno en una línea nueva. Sin moraleja final. '
                  'Si se corrige un dato, tiene que quedar claro cómo estaba y cómo queda, y no pueden ser iguales. Que nada se contradiga: la causa del problema, los datos y el resultado deben encajar.')
        return peninsular(self._pedir(pedido, {'type': 'object', 'required': ['ejemplo'], 'properties': {'ejemplo': TXT}}, fuente, aviso)['ejemplo'])

    def introducir(self, tema, subtemas, fuente='', aviso=''):
        """Introducción breve del tema: un único texto."""
        pedido = (f'Escribe la introducción del tema «{tema}», entre 80 y 120 palabras, en uno o dos párrafos: por qué importa en el trabajo diario '
                  f'y qué sabrá hacer el alumnado al terminarlo. No desarrolles el contenido. El tema tratará: {"; ".join(subtemas)}.')
        esquema = {'type': 'object', 'required': ['introduccion'], 'properties': {'introduccion': {'type': 'string'}}}
        return [{'tipo': 'parrafo', 'texto': peninsular(p), 'elementos': []} 
                for p in re.split(r'\n+', self._pedir(pedido, esquema, fuente, aviso)['introduccion'].strip()) if p.strip()]

    def dar_lineas(self, tipo, apartado, lugar, fuente='', aviso=''):
        """Líneas correctas para un ejercicio de errores. Los errores los pone después el programa."""
        que = {
            'cotejo': ('8 registros como los que se graban en ese sitio, todos con los mismos campos separados por «; » (por ejemplo: código, nombre y apellidos, fecha, importe). '
                       'Cada uno con un nombre y apellidos y al menos dos números de 4 cifras o más.'),
            'datos': ('8 anotaciones breves de datos, de 6 a 14 palabras, separadas por comas dentro de cada una. Reparte entre ellas siglas (DNI, NIF, IVA), abreviaturas (Sr., Sra., Dra., pág., tel., avda., c/), '
                      'símbolos (kg, km, h), días o meses y apellidos con tilde. Al menos dos de esas cosas en cada línea.'),
            'frases': ('8 frases completas de documentos de trabajo de ese sitio, de 12 a 22 palabras, con alguna coma. Reparte entre ellas siglas (DNI, NIF, IVA), abreviaturas (Sr., Sra., Dra., pág., tel., avda., c/), '
                       'días o meses, palabras acabadas en -ción y apellidos con tilde.')}[tipo]
        pedido = (f'Prepara el material de un ejercicio práctico sobre «{apartado}». Sucede en: {lugar}.\n'
                  '- "titulo": corto y sin numerar.\n'
                  '- "situacion": en 25 a 50 palabras, qué documento es y para qué se usa. No digas que hay errores ni qué hay que hacer.\n'
                  f'- "lineas": {que} TODAS PERFECTAMENTE ESCRITAS, sin ningún error, distintas entre sí y con datos ficticios. Sin numerarlas.')
        e = self._pedir(pedido, LINEAS, fuente, aviso)
        return {'titulo': peninsular(e['titulo']), 'situacion': peninsular(e['situacion']), 'lineas': [peninsular(re.sub(r'^\s*(?:\d+[.)]|[-•])\s+', '', x)) for x in e['lineas']]}

    def ejercitar(self, apartado, lugar, otro='', fuente='', aviso='', criterio=''):
        """Un caso práctico de decidir, clasificar, ordenar o planificar."""
        pedido = (f'Crea un ejercicio práctico sobre el apartado «{apartado}». Sucede en: {lugar}. '
                  + (f'Tiene que servir para evaluar este criterio oficial: «{criterio}». No cites el criterio. Si hay que encontrar errores, los datos traen el original y lo grabado, y en alguno no coinciden.\n' if criterio else
                     'Consiste en decidir, clasificar, ordenar o planificar algo aplicando lo explicado, NO en buscar ni corregir errores.\n')
                  + (f'Ya hay otro ejercicio, «{otro}»: este practica una destreza distinta y es más completo.\n' if otro else '') +
                  '- "titulo": corto y sin numerar.\n- "situacion": el caso de trabajo, en 30 a 60 palabras.\n'
                  '- "datos": de 6 a 12 elementos concretos y distintos, propios de este caso, que hagan falta para resolverlo. No remitas a archivos, imágenes ni anexos.\n'
                  '- "tareas": de 2 a 4 instrucciones que se puedan hacer en clase solo con lo explicado y esos datos.\n'
                  '- "solucion": la respuesta para el docente, concreta, una por tarea y en el mismo orden. Usa solo lo que aparece en "datos" y en la situación: no añadas hechos nuevos. Resuelve tú las tareas con esos datos y comprueba que salen.')
        e = self._pedir(pedido, CASO, fuente, aviso)
        return {k: [peninsular(x) for x in v] if isinstance(v, list) else peninsular(v) for k, v in e.items()}

    def preguntar(self, apartado, fuente='', aviso=''):
        """Dos preguntas de reflexión."""
        pedido = (f'Escribe dos preguntas de reflexión sobre el apartado «{apartado}». Abiertas, de una o dos frases: una sobre la propia experiencia '
                  'y otra que obligue a decidir ante un dilema. Que no se respondan con sí o no ni copiando una definición. Sin la respuesta.')
        return [peninsular(p) for p in self._pedir(pedido, PREGUNTAS, fuente, aviso)['preguntas']]

    def _pedir(self, pedido, esquema, fuente, aviso):
        if fuente:
            pedido += ('\nBásate en esta información comprobada y no la contradigas. Usa solo la parte que corresponda a lo que se te pide, '
                       f'con palabras sencillas. No cites ninguna norma que no aparezca aquí:\n<<<\n{fuente}\n>>>')
        return modelo.conversar_json([*self.memoria, {'role': 'user', 'content': pedido + aviso}], esquema, maximo=3500)

    def recordar(self, titulo, bloques, reserva=0):
        """Guarda lo aceptado para no repetirse, sin pasar de lo que cabe en el contexto."""
        self.memoria += [{'role': 'user', 'content': f'Redacta «{titulo}».'},
                         {'role': 'assistant', 'content': json.dumps({'bloques': bloques}, ensure_ascii=False)}]
        while len(self.memoria) > 3 and sum(len(m['content']) for m in self.memoria) > 34000 - reserva:
            del self.memoria[1:3]
