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
PROPUESTA = {'type': 'object', 'required': ['titulo', 'actividad', 'prepara', 'adaptar'], 'properties': {'titulo': TXT, 'actividad': TXT, 'prepara': TXT, 'adaptar': TXT}}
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


COMPLETO = 'La actividad tiene que practicar todo lo que pide el criterio, no solo una parte: nada de eso puede quedar únicamente en la versión más exigente.'


class Redactor:
    def __init__(self, nombre, encargo):
        self.nombre = nombre
        self.avisos, self.elementos = [], []
        self.memoria = [{'role': 'system', 'content': REGLAS.format(**encargo)}]

    def __enter__(self):
        return self

    def __exit__(self, *_):
        self.memoria = None

    def escribir(self, apartado, punto='', hermanos=(), con_puntos=False, propios=(), exigido=(), fuente='', aviso=''):
        """Redacta la explicación de un apartado o uno de sus puntos. Devuelve la lista de bloques."""
        if punto:
            pedido = f'Dentro del apartado «{apartado}», desarrolla solo este punto: «{punto}». Entre {'250 y 450' if len(exigido) > 6 else '130 y 220'} palabras.'
            if hermanos:
                pedido += f' Los otros puntos del apartado se piden aparte, no los toques: {"; ".join(hermanos)}.'
        elif con_puntos:
            pedido = f'Escribe solo la entrada del apartado «{apartado}»: un párrafo, entre 40 y 80 palabras. Los puntos se pedirán después.'
        else:
            pedido = f'Redacta la explicación del apartado «{apartado}». ' + ('Entre 380 y 560 palabras: el título nombra varias cosas y cada una necesita su explicación.' if ' y ' in apartado else 'Entre 280 y 420 palabras.')
        if propios:
            pedido += f'\nConceptos de este apartado: {"; ".join(propios)}.' + (' Trata solo los que correspondan a este punto.' if punto else '')
        if exigido and not con_puntos:
            pedido += f'\nTiene que quedar explicado, sin falta: {"; ".join(exigido)}. No lo enumeres: desarróllalo.'
        esquema = {'type': 'object', 'required': ['bloques'], 'properties': {'bloques': BLOQUES}}
        return _limpiar(self._pedir(pedido, esquema, fuente, aviso)['bloques'])

    def apartado_entero(self, titulo, puntos, propios, exigido, criterios, usados, lugar, persona, previo='', fuente='', aviso=''):
        """Explicación, ejemplo, actividad resuelta y preguntas en una sola petición: cuesta la mitad que por partes y todo encaja."""
        n = len(puntos)
        esquema = {'type': 'object', 'required': ['entrada', 'puntos', 'ejemplo', 'actividad', 'preguntas'], 'properties': {
            'entrada': BLOQUES, 'puntos': {'type': 'array', 'minItems': n, 'maxItems': n, 'items': {'type': 'object', 'required': ['punto', 'bloques'], 'properties': {'punto': TXT, 'bloques': BLOQUES}}},
            'ejemplo': TXT, 'preguntas': {**TEXTOS, 'minItems': 2, 'maxItems': 2},
            'actividad': {'type': 'object', 'required': ['titulo', 'criterio', 'otros_criterios', 'enunciado', 'prepara', 'solucion', 'simplificar', 'subir'], 'properties': {
                'titulo': TXT, 'criterio': {'type': 'string', 'enum': [c for c, _ in criterios] or ['ninguno']}, 'otros_criterios': TEXTOS,
                'enunciado': TXT, 'prepara': TXT, 'solucion': TXT, 'simplificar': TXT, 'subir': TXT}}}}
        pedido = (f'Escribe entero el apartado «{titulo}».\n'
                  + (f'Tiene {n} puntos, en este orden: {"; ".join(puntos)}.\n- "entrada": 40 a 80 palabras que presentan el apartado.\n- "puntos": la explicación de cada punto, entre 120 y 300 palabras según lo que pida.\n' if n else
                     '- "entrada": la explicación completa, entre 350 y 650 palabras.\n- "puntos": lista vacía.\n')
                  + '- "ejemplo": un caso de trabajo de 60 a 100 palabras, en un párrafo, que aplica lo explicado. Si el tema lleva cuentas, con cifras correctas y la operación a la vista. '
                  f'Sucede en: {lugar}. Protagonista: {persona}.\n'
                  '- "actividad": un caso práctico que se pueda hacer en clase sin más material que el que se da.\n'
                  '   "titulo": de 3 a 9 palabras. "criterio": el criterio oficial que más trabaja; elige uno de los que aún no tienen actividad. "otros_criterios": códigos de otros que también trabaja.\n'
                  '   "enunciado": entre 90 y 200 palabras, en un solo párrafo, tratando de «tú»: primero el caso con TODOS los datos que hacen falta y después las tareas numeradas 1), 2), 3)... Cada exigencia del criterio tiene su tarea.\n'
                  '   "prepara": qué material hace falta, en menos de 20 palabras. "solucion": la respuesta a cada tarea, para el docente, con las operaciones. Resuelve tú el caso antes de escribirlo y comprueba cada cuenta.\n'
                  '   "simplificar" y "subir": una forma concreta de hacerlo más fácil y otra de hacerlo más difícil, de 10 a 30 palabras, empezando por un verbo en imperativo dirigido al docente.\n'
                  '- "preguntas": dos preguntas abiertas y breves de reflexión, sin respuesta.\n')
        if propios:
            pedido += f'Conceptos de este apartado: {"; ".join(propios)}.\n'
        if exigido:
            pedido += 'Tiene que quedar explicado de verdad, no solo nombrado: ' + '; '.join(exigido) + '.\n'
        if usados:
            pedido += f'Criterios que ya tienen actividad: {", ".join(usados)}.\n'
        if previo:
            pedido += f'Esto es lo que ya hay en el tema. No lo repitas; puedes continuar sus casos:\n{previo}\n'
        return self._pedir(pedido, esquema, fuente, aviso)

    def rematar(self, texto, apartados, exigencias):
        """Con el tema entero delante, devuelve lo que pide el programa oficial y falta o solo se nombra."""
        esquema = {'type': 'object', 'required': ['faltan'], 'properties': {'faltan': {'type': 'array', 'items': {'type': 'object', 'required': ['codigo', 'apartado', 'bloques'], 'properties': {
            'codigo': TXT, 'apartado': {'type': 'string', 'enum': apartados}, 'bloques': BLOQUES}}}}}
        return self._pedir('Este es el tema terminado:\n<<<\n' + texto + '\n>>>\nY esto es lo que exige el programa oficial, con su código:\n' + exigencias
                           + '\nCompruébalo punto por punto. En "faltan" pon solo lo que no está o se nombra sin explicarlo: el código, el apartado donde encaja mejor y el texto que hay que añadir, '
                           'entre 60 y 200 palabras por cada cosa. No menciones el programa ni los criterios. Si no falta nada, devuelve la lista vacía.', esquema, '', '')['faltan']

    def completar(self, apartado, criterio, que_falta, fuente='', aviso=''):
        """Añade a un apartado ya escrito lo que exige un criterio oficial y no estaba."""
        pedido = (f'Al apartado «{apartado}» le falta algo del programa oficial: «{criterio}». En concreto: {que_falta}\n'
                  'Escribe solo el texto que hay que añadir, entre 60 y 150 palabras, para que el alumnado lo aprenda. '
                  'No repitas lo que ya está explicado ni nombres el programa oficial ni los criterios.')
        esquema = {'type': 'object', 'required': ['bloques'], 'properties': {'bloques': BLOQUES}}
        return _limpiar(self._pedir(pedido, esquema, fuente, aviso)['bloques'])

    def ejemplificar(self, apartado, lugar, persona, fuente='', aviso=''):
        """Un caso de trabajo concreto sobre lo que se acaba de explicar."""
        pedido = (f'Escribe el ejemplo del apartado «{apartado}», entre 50 y 70 palabras. Sucede en: {lugar}. Protagonista: {persona}. '
                  'Cuenta una sola situación con un solo problema: qué ocurre, qué hace la persona aplicando lo explicado y cómo queda. Todo seguido, en un párrafo. '
                  'Sin cuentas, porcentajes, totales ni objetivos numéricos, y con un único dato corregido como mucho. Sin moraleja final. '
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

    def ejercitar(self, apartado, lugar, otro='', fuente='', aviso='', criterio='', descartado=''):
        """Un caso práctico de decidir, clasificar, ordenar o planificar."""
        pedido = (f'Crea un ejercicio práctico sobre el apartado «{apartado}». Sucede en: {lugar}. '
                  + (f'Tiene que servir para evaluar este criterio oficial: «{criterio}». No cites el criterio. Si hay que encontrar errores, los datos traen el original y lo grabado, y en alguno no coinciden.\n' if criterio else
                     'Consiste en decidir, clasificar, ordenar o planificar algo aplicando lo explicado, NO en buscar ni corregir errores.\n')
                  + (f'Ya hay otro ejercicio, «{otro}»: este practica una destreza distinta y es más completo.\n' if otro else '') +
                  '- "titulo": corto y sin numerar.\n- "situacion": el caso de trabajo, en 30 a 60 palabras.\n'
                  '- "datos": de 6 a 12 elementos concretos y distintos, propios de este caso, que hagan falta para resolverlo. No remitas a archivos, imágenes ni anexos.\n'
                  '- "tareas": de 2 a 4 instrucciones que se puedan hacer en clase solo con lo explicado y esos datos.\n'
                  '- "solucion": la respuesta para el docente, concreta, una por tarea y en el mismo orden. Usa solo lo que aparece en "datos" y en la situación: no añadas hechos nuevos. Resuelve tú las tareas con esos datos y comprueba que salen.')
        if descartado:
            pedido += f'\n\nEste ejercicio sustituye a otro que se ha descartado. {descartado} El nuevo es distinto, con pocos datos, y no puede tener esos fallos: cuenta los elementos, haz las cuentas y comprueba que los objetivos cuadran con los totales.'
        e = self._pedir(pedido, CASO, fuente, aviso)
        return {k: [peninsular(x) for x in v] if isinstance(v, list) else peninsular(v) for k, v in e.items()}

    def proponer(self, apartado, criterios=(), otras=(), fuente='', aviso=''):
        """Una actividad para clase, sin datos ni solución: los pone el docente según el grupo. `criterios`: [(código, texto)] entre los que elegir."""
        pedido = (f'Propón una actividad de clase para practicar el apartado «{apartado}». El docente la desarrollará según el nivel del grupo.\n'
                  '- "titulo": de 3 a 9 palabras, sin numerar.\n'
                  '- "actividad": en 25 a 60 palabras y tratando al alumnado de «tú» (recibes, corrige, entrega; nunca «recibiréis» ni «corregid»), qué tiene que hacer y qué tiene que entregar o comprobar. Con lo explicado en el apartado, y que se pueda hacer en un aula.\n'
                  '- "prepara": en 8 a 25 palabras, qué material tiene que llevar el docente. Si no hace falta ninguno, dilo.\n'
                  '- "adaptar": en 15 a 40 palabras, cómo hacerla más sencilla y cómo hacerla más exigente.\n'
                  'No inventes una empresa, ni nombres, ni datos, ni cifras, ni des la solución.')
        if otras:
            pedido += f" Ya hay estas actividades en el tema; propón algo distinto: {'; '.join(otras)}."
        esquema = PROPUESTA
        if len(criterios) == 1:
            pedido += f'\nTiene que servir para evaluar este criterio oficial, sin citarlo: «{criterios[0][1]}». ' + COMPLETO
        elif criterios:
            pedido += '\nTiene que servir para evaluar uno de estos criterios oficiales, el que mejor corresponda a este apartado. No lo cites en los textos; pon su código en "criterio", o "ninguno". ' + COMPLETO + '\n' + '\n'.join(f'{c}: {t}' for c, t in criterios)
            esquema = {**PROPUESTA, 'required': [*PROPUESTA['required'], 'criterio'], 'properties': {**PROPUESTA['properties'], 'criterio': {'type': 'string', 'enum': [*(c for c, _ in criterios), 'ninguno']}}}
        r = self._pedir(pedido, esquema, fuente, aviso)
        codigo = criterios[0][0] if len(criterios) == 1 else r.get('criterio', 'ninguno')
        return {'tipo': 'propuesta', 'titulo': peninsular(r['titulo']).rstrip('.'), 'situacion': peninsular(r['actividad']), 'prepara': peninsular(r['prepara']), 'adaptar': peninsular(r['adaptar']),
                'datos': [], 'tareas': [], 'solucion': [], **({'criterio': codigo} if codigo != 'ninguno' else {})}

    def dar_textos(self, lugar, fuente='', aviso=''):
        """Tres textos para copiar contrarreloj. Las pulsaciones y las cuentas las pone el programa."""
        esquema = {'type': 'object', 'required': ['titulo', 'situacion', 'textos'], 'properties': {'titulo': TXT, 'situacion': TXT, 'textos': {
            'type': 'object', 'required': ['espanol', 'ingles', 'frances'], 'properties': {'espanol': TXT, 'ingles': TXT, 'frances': TXT}}}}
        pedido = (f'Prepara un ejercicio de velocidad de escritura: tres textos para copiar en un teclado. Sucede en: {lugar}.\n'
                  '- "titulo": corto y sin numerar.\n- "situacion": en 25 a 50 palabras, qué documentos son y por qué hay que copiarlos en tres idiomas. No expliques las tareas.\n'
                  '- "textos": uno en español, uno en inglés y otro en francés. Cada uno, un solo párrafo seguido de 65 a 90 palabras, natural, con datos ficticios, alguna cifra y signos de puntuación. '
                  'Perfectamente escritos en su idioma, con todas sus tildes y acentos. Que traten asuntos distintos y no sean traducciones unos de otros.')
        e = self._pedir(pedido, esquema, fuente, aviso)
        return {'titulo': peninsular(e['titulo']), 'situacion': peninsular(e['situacion']), 'textos': {k: re.sub(r'\s+', ' ', v).strip() for k, v in e['textos'].items()}}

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
