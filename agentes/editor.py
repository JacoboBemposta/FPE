"""Editor_modulo / Editor_unidad: monta el manual de un bloque, tema a tema."""
import json
import re
import time

import boe
import cobertura
import controles
import cronometro
import correccion
import erratas
import errores
import fuentes
import lector
import manual
import modelo
import repaso
import reglas
import reparto
import reutilizar
import soluciones
import ejemplos
import notas as notas_md
from redactor import Redactor, peninsular

BORRADORES = boe.DATOS / 'borradores'
# Se marcan con un comentario de Word solo los datos que el docente debe contrastar: normas, estudios,
# estadísticas, webs y valores técnicos. Las cifras corrientes (minutos, horas, distancias, fechas) no.
DUDOSO = re.compile(r'(\bLey (?:Orgánica )?\d|Real Decreto|\bRD\s?\d|\bart(?:ículo|\.)\s?\d|\bUNE\b|\bISO\b|Reglamento (?:\(UE\)|General)|'
                    r'Directiva \d|https?://|www\.|según (?:un |el |los |varios )?(?:estudio|informe)|(?:estudios|estadísticas) (?:indican|demuestran|muestran)|'
                    r'\d+(?:,\d+)?\s?% de (?:los|las) (?:trabajador|persona|emplead|empresa|lesion|accident)|\b\d+(?:[.,]\d+)?\s?(?:lux|dB|ppm)\b)', re.I)
RARO = re.compile(r'[\u0400-\u04ff\u0600-\u06ff\u3040-\u30ff\u4e00-\u9fff]')


def temario(b):
    """Agrupa los contenidos del BOE en temas -> subtemas -> puntos."""
    temas = []
    if not b['contenidos']:
        return temas
    base = min(c['nivel'] for c in b['contenidos'])
    for c in b['contenidos']:
        if c['nivel'] == base or not temas:
            temas.append({'titulo': c['texto'].rstrip('.: '), 'resto': []})
        else:
            temas[-1]['resto'].append(c)
    for t in temas:
        t['titulo'] = re.sub(r' de$', '', t['titulo'])
        sub = min((c['nivel'] for c in t['resto']), default=0)
        t['subtemas'] = []
        for c in t.pop('resto'):
            if c['nivel'] == sub or not t['subtemas']:
                t['subtemas'].append({'titulo': re.sub(r' de$', '', c['texto'].rstrip('.: ')), 'puntos': []})
            else:
                t['subtemas'][-1]['puntos'].append(c['texto'].rstrip('.: '))
        t['subtemas'] = t['subtemas'] or [{'titulo': '', 'puntos': []}]
    return temas


def _texto(bloques):
    return ' '.join(' '.join([x['texto'], *x['elementos']]) for x in bloques)


def repetidas(bloques, escritas):
    return [f for f in _frases(_texto(bloques)) if any(reparto.parecido(f, e) > 0.75 for e in escritas or ())]


# No corta tras una abreviatura: «Sr. Martínez», «pág. 5».
FIN_DE_FRASE = re.compile(r'(?<=[.!?])(?<!\b[Ss]r\.)(?<!\b[Dd]r\.)(?<!\b[Ss]ra\.)(?<!\b[Dd]ra\.)(?<!\bpág\.)(?<!\btel\.)(?<!\b[Aa]vda\.)(?<!\b[cC]\.)\s+(?=[A-ZÁÉÍÓÚÑ¿¡«])')


def sin_frases_repetidas(bloques, escritas):
    """Quita solo las frases que ya están escritas y conserva lo nuevo."""
    def ya(f):
        partes = _frases(f)
        return bool(partes) and (any(reparto.parecido(f, e) > 0.75 for e in escritas) or all(any(reparto.parecido(p, e) > 0.75 for e in escritas) for p in partes))

    salida = []
    for b in bloques:
        texto = ' '.join(f for f in FIN_DE_FRASE.split(b['texto']) if not ya(f))
        elementos = [x for x in b['elementos'] if not ya(x)]
        if elementos or (texto and not b['elementos']):
            salida.append({**b, 'texto': texto, 'elementos': elementos})
    return salida


def _palabras(t):
    return {p for p in re.findall(r'\w+', t.lower()) if len(p) > 3}


def sin_avisos_repetidos(bloques, dados):
    """Quita los recuadros «Importante» que dicen casi lo mismo que otro ya puesto en el tema."""
    salida = []
    for b in bloques:
        if b['tipo'] == 'importante':
            p = _palabras(_texto([b]))
            if any(len(p & q) > 0.45 * min(len(p), len(q)) for q in dados):
                continue
            dados.append(p)
        salida.append(b)
    return salida or bloques


def sin_elementos_repetidos(bloques, dados):
    """Quita de las listas los puntos que ya están en otra lista del tema; si se queda en nada, quita la lista."""
    salida = []
    for b in bloques:
        if b['tipo'] in ('lista', 'pasos') and b['elementos']:
            nuevos = [e for e in b['elementos'] if not any(e.lower() == x.lower() or reparto.parecido(e, x) > 0.85 for x in dados)]
            if len(nuevos) < len(b['elementos']) and (len(nuevos) < 2 or b['tipo'] == 'pasos' and len(nuevos) < len(b['elementos']) / 2):
                continue
            if b['tipo'] == 'lista':
                b = {**b, 'elementos': nuevos}
            dados += nuevos
        salida.append(b)
    return salida or bloques


def tipos_de_ejercicio(titulo):
    """Los de buscar errores solo tienen sentido en los apartados que enseñan a encontrarlos."""
    if fuentes.ES_ORTOGRAFIA.search(titulo):
        return 'datos', 'frases'
    if re.search(r'corrección de errores|verificaci|cotej', titulo, re.I):
        return 'cotejo', 'caso'
    return 'caso', 'caso'


def _frases(t):
    return [f.strip() for f in re.split(r'(?<=[.!?:;])\s+|\n', t) if len(f.split()) > 7]


def defectos(bloques, minimo, fuente='', escritas=()):
    """Motivos para devolver el texto al redactor."""
    todo, d = _texto(bloques), []
    if len(todo.split()) < minimo:
        d.append(f'es demasiado corto ({len(todo.split())} palabras); desarrolla más')
    if any(len(x['texto'].split()) > (190 if x['tipo'] == 'ejemplo' else 130) for x in bloques):
        d.append('tiene párrafos larguísimos; divídelos en párrafos cortos y listas')
    if RARO.search(todo) or controles.en_ingles(todo):
        d.append('contiene palabras en otro idioma')
    if re.search(r'\bCE?\d+\.\d|\*\*|^#', todo):
        d.append('contiene códigos de criterios o markdown')
    if re.search(r'no se (?:mencionan|citan) (?:leyes|normas)|(?:normas?|reglas?|información|según|de) (?:de )?(?:la|esta) ficha\b(?! de)|en este apartado (?:veremos|se )|(?:texto|ficha|información) (?:oficial |comprobada )?(?:entregad|proporcionad|comprobad)[oa]|atribuir (?:al|a la) (?:Real|Ley)|no (?:establecen?|fijan?|especifican?) (?:medidas|cu[aá]nto)|sin fijar medidas', todo, re.I):
        d.append('habla de las instrucciones en vez del tema')
    if pares := controles.pares_iguales(todo):
        d.append('pone como correcto e incorrecto lo mismo: ' + ' / '.join(f'«{p}»' for p in pares[:4]))
    lineas = '\n'.join('\n'.join([x['texto'], *x['elementos']]) for x in bloques)
    if malas := fuentes.atribuciones_falsas(lineas, fuente):
        d.append('atribuye a una norma algo que no dice: ' + ' / '.join(f'«{m}»' for m in malas))
    frases = [f.strip().lower() for f in re.split(r'[.!?]\s', todo) if len(f.split()) > 7]
    if len(frases) > len(set(frases)):
        d.append('repite frases')
    d += controles.aviso_letras(lineas)
    d += [p for x in bloques for p in reglas.porcentajes(x['texto'] + ' ' + ' '.join(x['elementos']))]
    if copias := repetidas(bloques, escritas):
        d.append('repite lo que ya está escrito en otro apartado; quita esto y aporta algo nuevo: ' + ' / '.join(f'«{f}»' for f in copias[:5]))
    if sectores := re.findall(r'\b[Ee]n una? (?:clínica|almacén|academia|ayuntamiento|taller|oficina|hospital|tienda|empresa)\b[^,.]*', todo) if escritas is not None and not any(b['tipo'] == 'ejemplo' for b in bloques) else []:
        d.append('sitúa la explicación en empresas: ' + ', '.join(sectores[:4]))
    return d


VUELTAS = 1  # veces que se devuelve al redactor lo que falta del programa oficial, con dos intentos; lo que siga faltando, en un comentario


class Editor:
    def __init__(self, cert, modulo, bloque, carpeta, programa='', prueba=False, ejercicios=False):
        self.con_ejercicios = ejercicios  # con datos y solución; si no, propuestas de actividad que desarrolla el docente
        self.entero = modelo.relevar() and not ejercicios
        self.hechos, self.temas, self.en_curso = {}, [], {}
        tipo = 'modulo' if bloque is modulo else 'unidad'
        self.nombre, self.nombre_redactor = f'Editor_{tipo}', f'Redactor_{tipo}'
        corregido = erratas.sin_erratas(bloque)  # el manual no hereda las erratas del BOE
        self.cert, self.modulo, self.bloque, self.programa = cert, corregido if bloque is modulo else erratas.sin_erratas(modulo), corregido, programa
        self.prueba = prueba
        marca = f'_{prueba}' if prueba else ''
        self.reparto = {}
        self.ruta = carpeta / f"{bloque['codigo']}_manual{marca}.docx"
        self.huella = ''  # del último Word que ha escrito el Editor: si el archivo no coincide, alguien lo ha corregido
        self.borrador = BORRADORES / cert['codigo'] / f"{bloque['codigo']}{marca}.json"

    def _contexto(self):
        donde = f"módulo «{self.modulo['nombre']}»" + ('' if self.bloque is self.modulo else f", unidad formativa «{self.bloque['nombre']}»")
        return f"Certificado de profesionalidad «{self.cert['nombre']}» (nivel {self.cert['nivel']}), {donde}."

    def _encargo(self, temas, n):
        ambito = f"Módulo: {self.modulo['nombre']}"
        if self.bloque is not self.modulo:
            ambito += f"\nUnidad formativa: {self.bloque['nombre']}"
        programa = (f'Programa que usa el alumnado: {self.programa}.\n' if self.programa else
                    'Si el tema trata de programas informáticos, no des rutas de menú de una marca o versión concreta.\n')
        return {'certificado': self.cert['nombre'], 'nivel': self.cert['nivel'], 'ambito': ambito, 'tema': temas[n]['titulo'],
                'programa': programa, 'otros': '; '.join(t['titulo'] for i, t in enumerate(temas) if i != n) or 'ninguno',
                'reparto': '\n'.join(f"{c}: {'; '.join(v)}" for c, v in self.reparto['conceptos'].items())}

    def _lugares(self, clave, claves):
        """Tres lugares para el ejemplo y los dos ejercicios. No se repiten hasta agotar la lista."""
        l, i = reparto.variados(self.reparto['lugares']), 3 * claves.index(clave)
        return [l[(i + k) % len(l)] for k in range(3)]

    def _exigir(self, pedir, revisar):
        """Pide un texto y lo devuelve una vez si tiene defectos. Si no mejora, se queda el mejor y se marca para revisar."""
        mejor, pegas, aviso = None, [], ''
        for _ in range(2):
            try:
                r = pedir(aviso)
            except modelo.SinRespuesta as e:
                pegas = pegas or [str(e)]
                continue
            nuevas = revisar(r)
            if mejor is None or len(nuevas) <= len(pegas):
                mejor, pegas = r, nuevas
            if not nuevas:
                break
            aviso = f"\nTu versión anterior se ha rechazado: {'; '.join(nuevas)}. Escríbela de nuevo."
        return mejor, pegas

    def _escrito(self, hechos_antes, tema_actual):
        """Frases de todo lo redactado hasta ahora, para detectar repeticiones entre temas."""
        for h in [*hechos_antes, tema_actual]:
            for s in h.get('subtemas', []):
                if s:
                    yield from (f for b in [s['textos']['entrada'], *s['textos']['puntos'], s['ejemplo']] for f in _frases(_texto(b)))

    def _apartado(self, redactor, titulo, tema, minimo, escritas, **datos):
        fuente = fuentes.para(titulo, tema, '' if datos.get('con_puntos') else datos.get('punto') or titulo)[1]
        b, pegas = self._exigir(lambda aviso: redactor.escribir(titulo, fuente=fuente, aviso=aviso, **datos),
                                lambda r: defectos(r, minimo, fuente, escritas))
        if b is None:
            return [{'tipo': 'importante', 'texto': 'PENDIENTE: el redactor no ha entregado este apartado.', 'elementos': []}], pegas
        b = sin_elementos_repetidos(sin_avisos_repetidos(b, redactor.avisos), redactor.elementos)
        redactor.recordar(datos.get('punto') or titulo, b, len(fuente))
        escritas += _frases(_texto(b))
        return b, pegas

    def _subtema(self, redactor, tema, s, clave, claves, escritas, exigencias):
        """Un apartado completo: explicación, ejemplo, ejercicios y preguntas."""
        if self.entero:
            try:
                return self._subtema_entero(redactor, tema, s, clave, claves, escritas, exigencias)
            except modelo.CambioDeMotor:
                self.entero = False
        t0, titulo = time.time(), s['titulo'] or tema['titulo']
        citas, fuente = fuentes.para(titulo, tema['titulo'])
        lugar, *otros = self._lugares(clave, claves)
        propios = self.reparto['conceptos'].get(clave, [])
        entrada, pegas = self._apartado(redactor, titulo, tema['titulo'], 25 if s['puntos'] else 200, escritas, con_puntos=bool(s['puntos']), propios=propios, exigido=exigencias.get(clave, ()))
        puntos = []
        for i, punto in enumerate(s['puntos'], 1):
            b, p = self._apartado(redactor, titulo, tema['titulo'], 90, escritas, punto=punto, hermanos=[p for p in s['puntos'] if p != punto], propios=propios,
                                  exigido=exigencias.get(f'{clave}.{i}', ()))
            puntos.append(b)
            pegas = [*pegas, *(f'{punto}: {x}' for x in p)]
        persona = reparto.PERSONAS[claves.index(clave) % len(reparto.PERSONAS)]
        bloque = lambda r: [{'tipo': 'ejemplo', 'texto': r, 'elementos': []}]
        caso, p1 = self._exigir(lambda a: redactor.ejemplificar(titulo, lugar, persona, fuente, a),
                                lambda r: [*defectos(bloque(r), 40, fuente, escritas), *controles.ejemplo(r), *(['el ejemplo es demasiado largo: 70 palabras como máximo y una sola situación'] if len(r.split()) > 90 else [])])
        ejemplo = bloque(controles.sin_correcciones_vacias(caso)) if caso else []
        escritas += _frases(_texto(ejemplo or []))
        ejercicios, p2 = [], []
        if not self.con_ejercicios:
            e, p2 = self._proponer(redactor, titulo, fuente)
            ejercicios = [e] if e else []
        for tipo, sitio in zip(tipos_de_ejercicio(titulo) if self.con_ejercicios else (), otros):
            e, p = self._ejercicio(redactor, tipo, titulo, sitio, ejercicios[0] if ejercicios else None, fuente)
            ejercicios += [e] if e else []
            p2 += p
        preguntas, p3 = self._exigir(lambda a: redactor.preguntar(titulo, fuente, a),
                                     lambda r: defectos([{'tipo': 'parrafo', 'texto': p, 'elementos': []} for p in r], 16, fuente, None))
        pegas = [*pegas, *(f'ejemplo: {x}' for x in p1), *(f'ejercicios: {x}' for x in p2), *(f'preguntas: {x}' for x in p3)]
        self._contar(f'{clave} {titulo}', _texto([x for b in (entrada, *puntos, ejemplo or []) for x in b]), t0, pegas)
        return {**s, 'textos': {'entrada': entrada, 'puntos': puntos}, 'ejemplo': ejemplo or [], 'ejercicios': ejercicios or [],
                'preguntas': preguntas or [], 'pegas': pegas, 'citas': citas}

    def _subtema_entero(self, redactor, tema, s, clave, claves, escritas, exigencias):
        """El apartado completo en una sola petición, para modelos con contexto amplio."""
        t0, titulo = time.time(), s['titulo'] or tema['titulo']
        citas, fuente = fuentes.para(titulo, tema['titulo'])
        exigido = [e for c in (clave, *(f'{clave}.{i}' for i in range(1, len(s['puntos']) + 1))) for e in exigencias.get(c, ())]
        usados = [c for p in self.propuestas for c in [p.get('criterio'), *p.get('otros', [])] if c]
        limpiar = lambda b: [{**x, 'texto': peninsular(x['texto']), 'elementos': [peninsular(e) for e in x['elementos']]} for x in b]

        def revisar(r):
            d = [f'falta un punto: se pidieron {len(s["puntos"])}'] if len(r['puntos']) != len(s['puntos']) else []
            for b in (r['entrada'], *(p['bloques'] for p in r['puntos'])):
                d += [x for x in defectos(b, 25 if s['puntos'] else 200, fuente, escritas) if not x.startswith('sitúa')]
            if not r['actividad']['solucion'].strip() or len(r['actividad']['enunciado'].split()) < 60:
                d.append('la actividad no tiene datos suficientes o le falta la solución')
            return d
        r, pegas = self._exigir(lambda a: redactor.apartado_entero(titulo, s['puntos'], self.reparto['conceptos'].get(clave, []), exigido, self.criterios_tema, usados, self._lugares(clave, claves)[0],
                                                                   reparto.PERSONAS[claves.index(clave) % len(reparto.PERSONAS)], '\n'.join(redactor.previo), fuente, a), revisar)
        if r is None:
            return {**s, 'textos': {'entrada': [{'tipo': 'importante', 'texto': 'PENDIENTE: el redactor no ha entregado este apartado.', 'elementos': []}], 'puntos': [[] for _ in s['puntos']]},
                    'ejemplo': [], 'ejercicios': [], 'preguntas': [], 'pegas': pegas, 'citas': citas}
        a, entrada = r['actividad'], limpiar(r['entrada'])
        puntos = [limpiar(p['bloques']) for p in r['puntos']]
        otros = [c for c in a['otros_criterios'] if c in dict(self.criterios_tema) and c != a['criterio']]
        punto = lambda x: re.sub(r'\s+', ' ', peninsular(x)).rstrip('. ') + '.'
        baja = lambda x: punto(x)[0].lower() + punto(x)[1:]
        e = {'tipo': 'propuesta', 'titulo': peninsular(a['titulo']).rstrip('.'), 'situacion': re.sub(r'\s+', ' ', peninsular(a['enunciado'])), 'criterio': a['criterio'], 'otros': otros,
             'prepara': baja(a['prepara']) + (f" Trabaja también los criterios {', '.join(otros)}." if len(otros) > 1 else f' Trabaja también el criterio {otros[0]}.' if otros else '') + ' Solución: ' + punto(a['solucion']),
             'adaptar': f"para simplificar, {baja(a['simplificar'])} Para subir el nivel, {baja(a['subir'])}", 'datos': [], 'tareas': [], 'solucion': []}
        self.propuestas.append(e)
        ejemplo = [{'tipo': 'ejemplo', 'texto': peninsular(r['ejemplo']), 'elementos': []}]
        redactor.previo.append(self._resumen(clave, {**s, 'ejemplo': ejemplo, 'ejercicios': [e]}))
        self._contar(f'{clave} {titulo}', _texto([x for b in (entrada, *puntos, ejemplo) for x in b]), t0, pegas)
        return {**s, 'textos': {'entrada': entrada, 'puntos': puntos}, 'ejemplo': ejemplo, 'ejercicios': [e], 'preguntas': [peninsular(p) for p in r['preguntas']], 'pegas': pegas, 'citas': citas}

    def _resumen(self, clave, s):
        """Lo que necesita saber el redactor de un apartado anterior para no repetirlo y seguir sus casos."""
        return (f"- {clave} {s['titulo']}. Explica: {'; '.join([*self.reparto['conceptos'].get(clave, []), *s['puntos']])}. Ejemplo: {_texto(s['ejemplo'])} "
                f"Actividad: {' '.join(e['situacion'] for e in s['ejercicios'])}")

    def _rematar(self, redactor, temas, n, h):
        """Una petición final por tema que completa lo que falte del programa oficial."""
        t0, partes = time.time(), []
        for k, s in enumerate(h['subtemas'], 1):
            partes.append(f"## {n + 1}.{k} {s['titulo']}\n{cobertura._bloques(s['textos']['entrada'])}")
            partes += [f'### {p}\n{cobertura._bloques(b)}' for p, b in zip(s['puntos'], s['textos']['puntos'])]
            partes += [f"Actividad: {e['situacion']}" for e in s['ejercicios']]
        pide = '\n'.join(f"{c}: {'; '.join(h['exigencias'].get(c) or [x])}" for c, x in [*cobertura.contenidos(temas[n], n), *cobertura.criterios(self.bloque, temas, n)])
        try:
            faltan = redactor.rematar('\n'.join(partes), [f'{n + 1}.{k}' for k in range(1, len(h['subtemas']) + 1)], pide)
        except (modelo.SinRespuesta, modelo.CambioDeMotor) as e:
            print(f'      repaso del programa sin respuesta: {e}', flush=True)
            return
        for x in faltan:
            s = h['subtemas'][int(x['apartado'].split('.')[1]) - 1]
            c = x['codigo'].split('.')
            destino = s['textos']['puntos'][int(c[2]) - 1] if x['codigo'].startswith(x['apartado'] + '.') and len(c) == 3 and int(c[2]) <= len(s['puntos']) else s['textos']['puntos'][-1] if s['puntos'] else s['textos']['entrada']
            destino.extend({**b, 'texto': peninsular(b['texto']), 'elementos': [peninsular(e) for e in b['elementos']]} for b in x['bloques'])
        h['rematado'] = [f"{x['codigo']} en {x['apartado']}" for x in faltan]
        print(f"      repaso del programa: {len(faltan)} añadidos ({'; '.join(h['rematado'])}), {time.time() - t0:.0f} s", flush=True)

    def _proponer(self, redactor, titulo, fuente, criterio=None):
        """Una propuesta de actividad. Sin `criterio`, el redactor elige entre los del tema que aún no tienen ninguna."""
        libres = [criterio] if criterio else [c for c in self.criterios_tema if c[0] not in {p.get('criterio') for p in self.propuestas}] or self.criterios_tema
        otras = [p['titulo'] for p in self.propuestas]
        e, pegas = self._exigir(lambda a: redactor.proponer(titulo, libres, otras, fuente, a),
                                lambda r: [*defectos([{'tipo': 'parrafo', 'texto': r['situacion'], 'elementos': [r['prepara'], r['adaptar']]}], 30, fuente, None), *controles.propuesta(r, otras)])
        if e:
            self.propuestas.append(e)
        return e, pegas

    @staticmethod
    def _contar(titulo, texto, t0, pegas):
        print(f"      {titulo[:74]}: {len(texto.split())} palabras, {time.time() - t0:.0f} s{'  REVISAR: ' + '; '.join(pegas)[:300] if pegas else ''}", flush=True)

    def _redactar_tema(self, temas, n, previo=None, solo=(), antes=()):
        """Crea un redactor para este tema, recoge su trabajo y lo destruye. Con `solo` rehace esos apartados o 'introduccion'."""
        tema, h = temas[n], previo or {}
        titulos = [s['titulo'] for s in tema['subtemas'] if s['titulo']] or [tema['titulo']]
        fuente, claves = fuentes.para('', tema['titulo'])[1], [c for c, _ in reparto.claves(temas)]
        if not solo:
            self.en_curso = {str(n): h}  # se va guardando: si se corta, sigue por el apartado que tocaba
        modelo.relevar('introduccion' not in h)  # Haiku solo entra al empezar un tema
        self._fijar_exigencias(temas, n, h)
        self._preparar_propuestas(temas, n, h)
        with Redactor(self.nombre_redactor, self._encargo(temas, n)) as redactor:
            print(f"  [{redactor.nombre} {n + 1}] creado: {tema['titulo']}", flush=True)
            if not solo and 'introduccion' not in h or 'introduccion' in solo:
                t0 = time.time()
                r, pegas = self._exigir(lambda a: redactor.introducir(tema['titulo'], titulos, fuente, a), lambda r: defectos(r, 60, fuente, None))
                h['introduccion'] = {'bloques': r or [], 'pegas': pegas}
                self._contar('Introducción', _texto(r or []), t0, pegas)
            hechos = h.setdefault('subtemas', [None] * len(tema['subtemas']))
            if solo:
                hechos[:] = [None if k + 1 in solo else x for k, x in enumerate(hechos)]
            redactor.previo = []  # resumen de los apartados ya escritos: enviarlos enteros era el 83 % del gasto
            normas = redactor.memoria[0]['content']
            criterios = '\n\nCriterios de evaluación oficiales del tema:\n' + '\n'.join(f'{c}: {x}' for c, x in self.criterios_tema)
            for k, s in enumerate(tema['subtemas']):
                if hechos[k] is None:
                    self.entero = modelo.relevar(tema_nuevo=False) and not self.con_ejercicios
                    redactor.memoria[0]['content'] = normas + (criterios if self.entero else '')  # al modelo local no le caben
                    hechos[k] = self._subtema(redactor, tema, s, f'{n + 1}.{k + 1}', claves, list(self._escrito(antes, h)), h['exigencias'])
                    self._guardar(self.hechos, self.temas)
                    if self.entero:
                        redactor.recordar(s['titulo'], hechos[k]['textos']['entrada'])  # por si sigue el modelo local
                    else:
                        redactor.previo.append(self._resumen(f'{n + 1}.{k + 1}', hechos[k]))
                else:
                    redactor.recordar(s['titulo'], hechos[k]['textos']['entrada'])
                    redactor.previo.append(self._resumen(f'{n + 1}.{k + 1}', hechos[k]))
            if self.entero and 'rematado' not in h:
                self._rematar(redactor, temas, n, h)
            self._completar(redactor, temas, n, h, antes)
        print(f'  [{self.nombre_redactor} {n + 1}] entregado y destruido', flush=True)
        return h

    def _preparar_propuestas(self, temas, n, h):
        self.criterios_tema = cobertura.criterios(self.bloque, temas, n)
        self.propuestas = [e for s in h.get('subtemas', []) if s for e in s['ejercicios'] if e['tipo'] == 'propuesta']

    def _fijar_exigencias(self, temas, n, h):
        """La lista cerrada de lo que pide el BOE para este tema. Se hace una sola vez, antes de redactar."""
        lista = [x for x in [*cobertura.contenidos(temas[n], n), *cobertura.criterios(self.bloque, temas, n)] if x[0] not in h.get('exigencias', {})]
        if lista:
            t0 = time.time()
            h['exigencias'] = {**h.get('exigencias', {}), **cobertura.exigencias(f"{self._contexto()} Tema «{temas[n]['titulo']}».", lista)}
            print(f"  [{self.nombre}] lista cerrada del programa oficial, tema {n + 1}: {sum(len(h['exigencias'][c]) for c, _ in lista)} puntos de {len(lista)} epígrafes y criterios, {time.time() - t0:.0f} s", flush=True)

    def _completar(self, redactor, temas, n, h, antes, pendientes=False):
        """Comprueba lo que pide el BOE y encarga lo que falte: los contenidos, como explicación; los criterios, como ejercicio.

        Con `pendientes` solo mira lo que quedó sin cubrir. Devuelve lo añadido: [(número de apartado, bloques, ejercicio)]."""
        tema, anadido = temas[n], []
        contexto = f"{self._contexto()} Tema «{tema['titulo']}»."
        self._fijar_exigencias(temas, n, h)

        def explicar(x):
            s = h['subtemas'][int(x['apartado'].split('.')[1]) - 1]
            titulo = s['titulo'] or tema['titulo']
            # Lo exige el programa oficial: solo se rechaza si ya está en este mismo apartado, no si lo menciona otro.
            fuente, escritas = fuentes.para(titulo, tema['titulo'])[1], list(self._escrito([], {'subtemas': [s]}))
            b, pegas = self._exigir(lambda a: sin_frases_repetidas(redactor.completar(titulo, x['criterio'], x['que_falta'] + (f". Un intento anterior se rechazó: {x['rechazo']}" if x.get('rechazo') else ''), fuente, a), escritas), lambda r: defectos(r, 30, fuente))
            if b and not pegas:
                punto = x['codigo'].split('.')[2:] if x['codigo'][0].isdigit() else []
                destino = s['textos']['puntos'][int(punto[0]) - 1] if punto else s['textos']['puntos'][-1] if s['puntos'] and not x['codigo'][0].isdigit() else s['textos']['entrada']
                destino.extend(b)
                anadido.append((int(x['apartado'].split('.')[1]) - 1, b, None))
                redactor.recordar(x['criterio'], b, len(fuente))
                print(f"      explicación añadida en {x['apartado']}: {x['codigo']} {x['criterio'][:70]}", flush=True)
            else:
                x['rechazo'] = '; '.join(pegas)[:400] or 'sin respuesta'
                x['sin_fuente'] = 'atribuye a una norma' in x['rechazo']
                print(f"      explicación rechazada en {x['apartado']}: {x['codigo']} {'; '.join(pegas)[:200] or 'sin respuesta'}", flush=True)

        def practicar(x):
            s = h['subtemas'][int(x['apartado'].split('.')[1]) - 1]
            if sum('criterio' in e for e in s['ejercicios']) >= 2 or any(e.get('criterio') == x['codigo'] for e in s['ejercicios']):  # más ejercicios extra en un apartado se repiten
                return
            titulo, lugares = s['titulo'] or tema['titulo'], reparto.variados(self.reparto['lugares'])
            fuente, sitio = fuentes.para(titulo, tema['titulo'])[1], lugares[-1 - len(h.get('ejercicios_extra', [])) % len(lugares)]
            if not self.con_ejercicios:
                e, pegas = self._proponer(redactor, titulo, fuente, (x['codigo'], x['criterio']))
                if e:
                    s['ejercicios'].append(e)
                    anadido.append((int(x['apartado'].split('.')[1]) - 1, None, e))
                    print(f"      actividad propuesta en {x['apartado']}: {x['codigo']} {x['criterio'][:70]}{' REVISAR: ' + '; '.join(pegas)[:160] if pegas else ''}", flush=True)
                return
            de_velocidad = cronometro.PIDE.search(x['criterio'])
            if de_velocidad:
                e, pegas = self._exigir(lambda a: redactor.dar_textos(sitio, fuente, a),
                                        lambda r: [*defectos([{'tipo': 'parrafo', 'texto': f"{r['situacion']} {r['textos']['espanol']}", 'elementos': []}], 60, fuente, None), *cronometro.defectos(r)])
            else:
                e, pegas = self._exigir(lambda a: redactor.ejercitar(titulo, sitio, '; '.join(y['titulo'] for y in s['ejercicios']), fuente, a, x['criterio']),
                                        lambda r: [*defectos([{'tipo': 'parrafo', 'texto': r['situacion'], 'elementos': [*r['datos'], *r['tareas']]}], 40, fuente, None),
                                                   *controles.caso(r, libre=True)])
            if e and pegas:
                print(f"      ejercicio rechazado en {x['apartado']}: {x['codigo']} {'; '.join(pegas)[:200]}", flush=True)
            if e and not pegas:
                e = cronometro.montar({**e, 'tipo': 'cronometro', 'criterio': x['codigo']}) if de_velocidad else {**e, 'tipo': 'caso', 'criterio': x['codigo']}
                s['ejercicios'].append(e)
                anadido.append((int(x['apartado'].split('.')[1]) - 1, None, e))
                h.setdefault('ejercicios_extra', []).append(x['codigo'])
                print(f"      ejercicio añadido en {x['apartado']}: {x['codigo']} {x['criterio'][:70]}", flush=True)

        for que, rotulo, lista in (('contenidos', 'tabla de contenidos', cobertura.contenidos(tema, n)),
                                   ('criterios', 'criterios de evaluación', cobertura.criterios(self.bloque, temas, n))):
            t0, anterior = time.time(), None
            if not modelo.COBERTURA and not pendientes:
                h['sin_comprobar'] = [*dict.fromkeys([*h.get('sin_comprobar', []), rotulo])]
                print(f'  [{self.nombre}] {rotulo}, tema {n + 1}: sin comprobar, queda para la revisión externa', flush=True)
                continue
            if pendientes and que in h:
                anterior = h.get(que, [])
                abiertos = {x['codigo'] for x in anterior if x['estado'] != 'cubierto'}
                lista = [x for x in lista if x[0] in abiertos]
                if not lista:
                    continue
            try:
                estado = cobertura.comprobar(contexto, h, n, lista, que)
                primero = sum(x['estado'] == 'cubierto' for x in estado)
                for vuelta in range(1, VUELTAS + 1):
                    faltan = [x for x in estado if x['estado'] != 'cubierto' and not x.get('sin_fuente')]
                    if not faltan:
                        break
                    print(f"      {rotulo}, vuelta {vuelta}: faltan {', '.join(x['codigo'] for x in faltan)}", flush=True)
                    hechos_antes = len(anadido)
                    for x in faltan:
                        if que == 'contenidos':
                            x['apartado'] = '.'.join(x['codigo'].split('.')[:2])  # cada epígrafe, en su sitio
                        explicar(x)  # primero se enseña; en los criterios, además, se practica
                        if que == 'criterios':
                            practicar(x)
                    if len(anadido) == hechos_antes:  # nada nuevo que comprobar; la siguiente vuelta ya sabe por qué se rechazó
                        continue
                    nuevo = {x['codigo']: x for x in cobertura.comprobar(contexto, h, n, [(x['codigo'], x['criterio']) for x in faltan], que)}
                    estado = [{**nuevo[x['codigo']], **{k: x[k] for k in ('rechazo', 'sin_fuente') if x.get(k)}} if x['codigo'] in nuevo else x for x in estado]
            except modelo.SinRespuesta:
                print(f'  [{self.nombre}] AVISO: sin comprobar {rotulo} del tema {n + 1}', flush=True)
                h.setdefault('sin_comprobar', []).append(rotulo)
                continue
            h[que] = [next((y for y in estado if y['codigo'] == x['codigo']), x) for x in anterior] if anterior else estado
            if rotulo in h.get('sin_comprobar', []):
                h['sin_comprobar'].remove(rotulo)
            mal = [x for x in estado if x['estado'] != 'cubierto']
            print(f"  [{self.nombre}] {rotulo}, tema {n + 1}: {len(estado) - len(mal)} de {len(estado)} cubiertos (al principio, {primero}), {time.time() - t0:.0f} s"
                  + ''.join(f"\n      {x['estado'].upper()} {x['codigo']} {x['criterio'][:80]}: {x['que_falta'][:160]}{' (SIN FUENTE COMPROBADA)' if x.get('sin_fuente') else ''}" for x in mal), flush=True)
        return anadido

    def _mirar_en_la_unidad(self, hechos):
        """Un criterio puede trabajarse en otro tema: antes de avisar de que falta, se busca en los demás."""
        for n, h in sorted(hechos.items(), key=lambda p: int(p[0])):
            for i, x in enumerate(h.get('criterios', [])):
                if x['estado'] == 'cubierto' or x.get('buscado_en_la_unidad') or not x.get('puntos'):
                    continue
                puntos = x['puntos']
                for m, otro in sorted(hechos.items(), key=lambda p: int(p[0])):
                    faltan = [p['punto'] for p in puntos if not p['esta']]
                    if m == n or not faltan:
                        continue
                    try:
                        r = cobertura.comprobar(f"{self._contexto()} Tema «{self.temas[int(m)]['titulo']}».", {**otro, 'exigencias': {x['codigo']: faltan}}, int(m), [(x['codigo'], x['criterio'])])
                    except modelo.SinRespuesta:
                        break
                    halla = {p['punto']: p for p in r[0]['puntos'] if p['esta']}
                    puntos = [halla.get(p['punto'], p) if not p['esta'] else p for p in puntos]
                else:
                    h['criterios'][i] = x = {**cobertura.resumir(x['codigo'], x['criterio'], puntos), 'buscado_en_la_unidad': True}
                    print(f"  [{self.nombre}] {x['codigo']} buscado en los demás temas: {'cubierto en ' + x['apartado'] if x['estado'] == 'cubierto' else 'sigue ' + x['estado']}", flush=True)

    def _completar_hecho(self, temas, n, h, antes):
        """Encarga a un redactor nuevo lo que falta en un tema ya terminado y revisa solo lo añadido. Devuelve si ha cambiado algo."""
        t0, tema = time.time(), temas[n]
        self._preparar_propuestas(temas, n, h)
        if all(x['estado'] == 'cubierto' for q in ('contenidos', 'criterios') for x in h.get(q, [])) and not h.get('sin_comprobar'):
            return False
        with Redactor(self.nombre_redactor, self._encargo(temas, n)) as redactor:
            print(f"  [{redactor.nombre} {n + 1}] creado para completar: {tema['titulo']}", flush=True)
            for s in h['subtemas']:
                redactor.recordar(s['titulo'] or tema['titulo'], [*s['textos']['entrada'], *(b for p in s['textos']['puntos'] for b in p)])
            anadido = self._completar(redactor, temas, n, h, antes, pendientes=True)
        print(f'  [{self.nombre_redactor} {n + 1}] entregado y destruido', flush=True)
        if anadido:
            h.pop('revisado', None)
        if anadido and modelo.REVISION:
            dudas = list(h['revision']['dudas'])
            self._revisar_anadido(tema, h, anadido)
            self._repasar_anadido(temas, n, h, dudas, anadido)
        print(f'  [{self.nombre}] tema {n + 1} completado: {len(anadido)} añadidos, {time.time() - t0:.0f} s', flush=True)
        return bool(anadido)

    def _revisar_anadido(self, tema, h, anadido):
        contexto, rev = f"Certificado «{self.cert['nombre']}», {self.bloque['nombre']}, tema «{tema['titulo']}».", h['revision']
        secciones = []
        for k, bloques, e in anadido:
            titulo = h['subtemas'][k]['titulo'] or tema['titulo']
            fuente = fuentes.para(titulo, tema['titulo'])[1]
            if bloques:
                secciones.append((titulo, list(correccion._de_bloques(bloques)), fuente))
            elif e['tipo'] == 'propuesta':
                secciones.append((f"Actividad de {h['subtemas'][k]['titulo']}", [(e, q) for q in ('situacion', 'prepara', 'adaptar')], fuente))
            elif e['tipo'] == 'cronometro':
                secciones.append((f'Textos para copiar de {titulo}', [(e, 'situacion'), *((e['textos'], q) for q in e['textos'])], ''))
        cambios, dudas, descartes, fallos = correccion.revisar(contexto, secciones)
        sol_cambios, sol_dudas = [], []
        for k, _, e in anadido:
            if e and e['tipo'] == 'cronometro':
                cronometro.montar(e)
            elif e and e['tipo'] != 'propuesta':
                titulo = h['subtemas'][k]['titulo'] or tema['titulo']
                try:
                    c, d = soluciones.revisar_ejercicio(contexto, titulo, soluciones._explicado(h['subtemas'][k]), e, fuentes.para(titulo, tema['titulo'])[1])
                except modelo.SinRespuesta:
                    fallos.append(e['titulo'])
                    continue
                sol_cambios, sol_dudas = sol_cambios + c, sol_dudas + d
        for destino, nuevos in ((rev['cambios'], cambios), (rev['dudas'], dudas), (rev['descartes'], descartes), (rev['sin_revisar'], fallos),
                                (rev['soluciones']['cambios'], sol_cambios), (rev['soluciones']['dudas'], sol_dudas)):
            destino.extend(nuevos)
        print(f"  [{self.nombre}] revisado lo añadido: {len(cambios) + len(sol_cambios)} correcciones, {len(dudas) + len(sol_dudas)} dudas"
              f"{', SIN REVISAR: ' + '; '.join(fallos) if fallos else ''}", flush=True)

    def _encargar_otro(self, temas, n, h):
        """Función que pide a un redactor nuevo otro ejercicio en lugar de uno defectuoso."""
        tema = temas[n]
        lugares, usados = reparto.variados(self.reparto['lugares']), [0]

        def pedir(k, i, e, motivos):
            s = h['subtemas'][k]
            titulo, criterio = s['titulo'] or tema['titulo'], e.get('criterio', '')
            fuente = fuentes.para(titulo, tema['titulo'])[1]
            otros = [x for j, x in enumerate(s['ejercicios']) if j != i]
            sitio = lugares[(11 * n + 3 * k + usados[0]) % len(lugares)]
            usados[0] += 1
            pide = next((x['criterio'] for x in h.get('criterios', []) if x['codigo'] == criterio), '')
            libre = bool(criterio) or 'cotejo' in tipos_de_ejercicio(titulo)
            with Redactor(self.nombre_redactor, self._encargo(temas, n)) as redactor:
                redactor.recordar(titulo, [*s['textos']['entrada'], *(b for p in s['textos']['puntos'] for b in p)])
                r, pegas = self._exigir(lambda a: redactor.ejercitar(titulo, sitio, '; '.join(x['titulo'] for x in otros), fuente, a, pide,
                                                                     f"Se llamaba «{e['titulo']}» y tenía estos fallos: {' / '.join(motivos)[:900]}"),
                                        lambda r: [*defectos([{'tipo': 'parrafo', 'texto': r['situacion'], 'elementos': [*r['datos'], *r['tareas']]}], 60, fuente, None),
                                                   *controles.caso(r, next((x for x in otros if x['tipo'] == 'caso'), None), libre)])
            return r and {**r, 'tipo': 'caso', **({'criterio': criterio} if criterio else {})}, pegas
        return pedir

    def _repasar_anadido(self, temas, n, h, dudas, anadido):
        """Lo que se añade al final también pasa por la segunda opinión. `dudas`: las que ya había, que no se vuelven a mirar."""
        tema, rev = temas[n], h['revision']
        contexto = f"Certificado «{self.cert['nombre']}», {self.bloque['nombre']}, tema «{tema['titulo']}»."
        nuevas = [d for d in rev['dudas'] if not any(d is x for x in dudas)]
        rev['dudas'] = nuevas
        textos = repaso.textos(contexto, h, tema['titulo'])
        rev['dudas'] = [*dudas, *rev['dudas']]
        titulos = {e['titulo'] for _, _, e in anadido if e and e['tipo'] == 'caso'}
        bien, rehechos, pendientes = repaso.ejercicios(contexto, h, tema['titulo'], self._encargar_otro(temas, n, h), titulos) if titulos else (0, 0, 0)
        print(f'  [{self.nombre}] repasado lo añadido: {textos} textos y {bien} soluciones corregidos, {rehechos} ejercicios sustituidos, {pendientes} con avisos', flush=True)

    def _repasar(self, temas, n, h, antes):
        """Segunda opinión sobre los avisos y otro ejercicio en lugar de cada uno defectuoso. Después se vuelven a mirar los criterios."""
        t0, tema = time.time(), temas[n]
        contexto = f"Certificado «{self.cert['nombre']}», {self.bloque['nombre']}, tema «{tema['titulo']}»."
        print(f'  [{self.nombre}] repaso del tema {n + 1}: avisos pendientes y ejercicios defectuosos', flush=True)
        textos = repaso.textos(contexto, h, tema['titulo'])
        soluciones_ok, rehechos, pendientes = repaso.ejercicios(contexto, h, tema['titulo'], self._encargar_otro(temas, n, h))
        if rehechos:
            try:
                h['criterios'] = cobertura.comprobar(f"{self._contexto()} Tema «{tema['titulo']}».", h, n, cobertura.criterios(self.bloque, temas, n), 'criterios')
            except modelo.SinRespuesta:
                h.setdefault('sin_comprobar', []).append('criterios de evaluación')
            self._completar_hecho(temas, n, h, antes)
        h['repasado'] = True
        print(f'  [{self.nombre}] repasado el tema {n + 1}: {textos} textos y {soluciones_ok} soluciones corregidos, {rehechos} ejercicios sustituidos, {pendientes} con avisos, {time.time() - t0:.0f} s', flush=True)

    def _ejercicio(self, redactor, tipo, titulo, sitio, otro, fuente):
        """Un ejercicio. En los de errores, el redactor da las líneas correctas y el programa pone los fallos."""
        def comunes(situacion, elementos, minimo):
            d = defectos([{'tipo': 'parrafo', 'texto': situacion, 'elementos': elementos}], minimo, fuente, None)
            if re.search(r'\b(?:adjunt|anex|siguiente imagen|archivo proporcionado|documento proporcionado)', situacion, re.I):
                d.append('remite a materiales que no existen')
            return d
        if tipo == 'caso':
            e, p = self._exigir(lambda a: redactor.ejercitar(titulo, sitio, otro['titulo'] if otro else '', fuente, a),
                                lambda r: [*comunes(r['situacion'], [*r['datos'], *r['tareas']], 60), *controles.caso(r, otro)])
            return e and {**e, 'tipo': 'caso'}, p
        poner = errores.cotejo if tipo == 'cotejo' else errores.ortografia
        def revisar(r):
            d = [*comunes(r['situacion'], [], 12), *controles.lineas(r, [] if tipo == 'cotejo' else errores.dudosas(r['lineas']))]
            if len(poner(r['lineas'])) < 3:
                d.append('las líneas no tienen lo que se pide en cada una; sigue la descripción de "lineas"')
            return d
        e, p = self._exigir(lambda a: redactor.dar_lineas(tipo, titulo, sitio, fuente, a), revisar)
        if not e:
            return None, p
        puestos = poner(e['lineas'])
        malas = {x['linea']: x['mal'] for x in puestos}
        numeros = ', '.join(str(x['linea']) for x in puestos)
        if tipo == 'cotejo':
            tareas = ['Compara cada línea grabada con su original, campo a campo, y señala las que no coinciden.', 'Escribe el dato correcto de cada línea con error.',
                      'Clasifica cada error: cifras intercambiadas, cifra omitida, cifra repetida o letras intercambiadas.']
        else:
            tareas = ['Señala las líneas que tienen un error. Hay como máximo uno en cada línea, y algunas están bien.', 'Escribe correctamente las líneas con error.', 'Explica qué regla no se ha cumplido en cada una.']
        return {'tipo': tipo, 'titulo': e['titulo'], 'situacion': e['situacion'], 'original': e['lineas'] if tipo == 'cotejo' else [],
                'datos': [malas.get(n, l) for n, l in enumerate(e['lineas'], 1)], 'tareas': tareas, 'errores': puestos,
                'solucion': [f'Tienen error las líneas {numeros}. Las demás están bien.', 'Está en la tabla, columna «Correcto».', 'Está en la tabla, columna «Error».']}, p

    def _fase(self, h, nombre, vacio, hacer):
        """Una parte de la revisión. Se guarda al terminar, para no repetirla si algo se corta. Si falla, queda señalada y se sigue."""
        fases = h.setdefault('fases', {})
        if nombre not in fases:
            try:
                fases[nombre] = list(hacer())
            except modelo.FALLO as e:
                modelo.anotar(e, f'revisión de {nombre}')
                fases[nombre] = list(vacio)
            self._guardar(self.hechos, self.temas)
        return fases[nombre]

    def _revisar_tema(self, temas, n, h):
        """Revisión final: corrige errores reales y deja constancia de cada cambio."""
        t0, tema = time.time(), temas[n]
        contexto = f"Certificado «{self.cert['nombre']}», {self.bloque['nombre']}, tema «{tema['titulo']}»."
        cambios, dudas, descartes, fallos = self._fase(h, 'textos', ([], [], [], ['todos los textos']), lambda: correccion.revisar(contexto, [
            (seccion, sitios, fuentes.para(apartado, tema['titulo'])[1]) for seccion, sitios, apartado in correccion.huecos(h)
            if sitios and not seccion.startswith('Ejemplo de ')]))  # los ejemplos se revisan aparte, una sola vez
        print(f'  [{self.nombre}] textos comprobados: {len(cambios)} correcciones, {len(dudas)} dudas, {time.time() - t0:.0f} s', flush=True)
        t1 = time.time()
        ej_cambios, ej_dudas, ej_fallos = self._fase(h, 'ejemplos', ([], [], ['todos los ejemplos']), lambda: ejemplos.revisar(contexto, h, tema['titulo']))
        cambios = [*cambios, *ej_cambios]
        dudas = [d for d in dudas if not any(d['antes'] in e['antes'] or e['antes'] in d['antes'] for e in ej_dudas)] + ej_dudas
        fallos = [*fallos, *ej_fallos]
        print(f'  [{self.nombre}] ejemplos comprobados aparte: {len(ej_cambios)} correcciones, {len(ej_dudas)} dudas, {time.time() - t1:.0f} s', flush=True)
        t1 = time.time()
        sol_cambios, sol_dudas, sol_fallos = self._fase(h, 'soluciones', ([], [], ['todas las soluciones']), lambda: soluciones.revisar(contexto, h, tema['titulo']))
        print(f"  [{self.nombre}] ejercicios resueltos aparte: {len(sol_cambios)} soluciones corregidas, {len(sol_dudas)} dudas"
              f"{', SIN REVISAR: ' + '; '.join(sol_fallos) if sol_fallos else ''}, {time.time() - t1:.0f} s", flush=True)
        h.pop('fases', None)
        h['revision'] = {'cambios': cambios, 'dudas': dudas, 'descartes': descartes, 'sin_revisar': [*fallos, *sol_fallos],
                         'soluciones': {'cambios': sol_cambios, 'dudas': sol_dudas}}
        print(f"  [{self.nombre}] revisado el tema {n + 1}: {len(cambios)} errores corregidos, {len(dudas)} dudas en comentarios, {len(descartes)} propuestas descartadas"
              f"{', SIN REVISAR: ' + '; '.join(fallos) if fallos else ''}, {time.time() - t0:.0f} s", flush=True)

    def _sin_revision(self, n, h):
        """Con AGENTES_REVISION=0 el tema queda terminado sin que el modelo lo revise. El programa oficial se comprueba al redactar, salvo con AGENTES_COBERTURA=0."""
        h.pop('fases', None)
        h.setdefault('revision', {'cambios': [], 'dudas': [], 'descartes': [], 'sin_revisar': [], 'soluciones': {'cambios': [], 'dudas': []}})
        h['repasado'] = h['revision_externa'] = True
        print(f'  [{self.nombre}] tema {n + 1} terminado sin revisión del modelo: queda pendiente de la revisión externa', flush=True)

    def _copiar_sin_revisar(self, n, h):
        """Guarda el tema tal como lo entrega el redactor, para poder evaluar la revisión."""
        f = self.borrador.with_suffix('.sin_revisar.json')
        copia = json.loads(f.read_text(encoding='utf-8')) if f.exists() else {'reparto': self.reparto, 'temas': {}}
        copia['temas'][str(n)] = h
        f.write_text(json.dumps(copia, ensure_ascii=False, indent=1), encoding='utf-8')

    def _guardar(self, hechos, temas):
        self.borrador.parent.mkdir(parents=True, exist_ok=True)
        self.borrador.write_text(json.dumps({'completo': len(hechos) == len(temas), 'reparto': self.reparto, 'docx': self.huella, 'temas': hechos, 'en_curso': self.en_curso}, ensure_ascii=False, indent=1),
                                 encoding='utf-8')

    def _montar(self, hechos, temas):
        doc = manual.Manual(self.cert, self.modulo, self.bloque, temas, self.ruta, any(e['tipo'] != 'propuesta' for h in hechos.values() for s in h['subtemas'] for e in s['ejercicios']))
        for n, t in enumerate(temas):
            if str(n) in hechos:
                doc.anadir_tema(n + 1, t['titulo'], hechos[str(n)], DUDOSO)
        doc.anadir_solucionario(temas, hechos)
        if self._corregido():  # lo han cambiado mientras se trabajaba: se guarda aparte
            aparte = self.ruta.with_name(f'{self.ruta.stem}_corregido_{time.strftime("%Y%m%d_%H%M%S")}.docx')
            self.ruta.rename(aparte)
            print(f'[{self.nombre}] AVISO: el Word tenía cambios tuyos; está guardado como {aparte.name}', flush=True)
        doc.guardar()
        self.huella = lector.huella(self.ruta)
        self._guardar(hechos, temas)
        return doc

    def _corregido(self):
        return bool(self.huella) and self.ruta.exists() and lector.huella(self.ruta) != self.huella

    def editar(self, solo_temas=None, rehacer=(), notas=(), completar=False):
        """Redacta y revisa tema a tema y monta el Word. Las diapositivas se encargan aparte, con el Word ya corregido."""
        temas = temario(self.bloque)
        previo = json.loads(self.borrador.read_text(encoding='utf-8')) if self.borrador.exists() else {}
        if not previo and not self.ruta.exists() and not self.prueba and not self.programa and not solo_temas and (r := reutilizar.manual(self.cert, self.bloque, temario, self.con_ejercicios)):
            previo = r[0]
            print(f"[{self.nombre}] {self.bloque['codigo']} ya está hecho en {r[1]} con el mismo programa oficial: se aprovecha"
                  + (f", y se redacta solo lo nuevo: {', '.join(r[2])}" if r[2] else ' entero'), flush=True)
            # Ya corregido por la revisión externa: el Word se copia tal cual, con sus comentarios y su aviso
            if not r[2] and all(h.get('revisado') for h in previo['temas'].values()) and reutilizar.copiar_word(self.cert, self.modulo, self.bloque, r[1], self.ruta):
                self.reparto, self.huella = previo['reparto'], lector.huella(self.ruta)
                previo['docx'] = self.huella
                self.hechos, self.temas = previo['temas'], temas
                self._guardar(previo['temas'], temas)
                print(f"[{self.nombre}] {self.ruta.name}: copiado de {r[1]}, ya revisado", flush=True)
        hechos, self.huella = previo.get('temas', {}), previo.get('docx', '')
        self.con_ejercicios |= any(e['tipo'] != 'propuesta' for h in hechos.values() for s in h['subtemas'] for e in s['ejercicios'])  # no se mezclan
        self.hechos, self.temas, a_medias = hechos, temas, previo.get('en_curso', {})
        if hechos and 'reparto' not in previo:
            print(f"[{self.nombre}] {self.ruta.name} es de la versión anterior y no se toca. Para rehacerlo, borra el .docx y {self.borrador}.")
            return
        if self.ruta.exists() and previo.get('completo') and all('revision' in h and 'repasado' in h for h in hechos.values()) and not rehacer and not notas and not completar:
            print(f"[{self.nombre}] {self.ruta.name} ya está terminado y revisado; no se toca.")
            return
        if self._corregido():
            print(f'[{self.nombre}] {self.ruta.name} tiene correcciones hechas en Word y no se toca, para no perderlas. '
                  'Si quieres generarlo otra vez, cambia antes el nombre de ese archivo.')
            return
        print(f"[{self.nombre}] {self.bloque['codigo']} {self.bloque['nombre']}: {len(temas)} temas. Empieza a las {time.strftime('%H:%M:%S')}", flush=True)
        inicio = time.time()
        self.reparto = previo.get('reparto') or reparto.repartir(self._contexto(), temas, self.bloque['capacidades'])
        for n in range(len(temas)):
            antes = [hechos[str(i)] for i in range(len(temas)) if i != n and str(i) in hechos]
            solo = [int(p) if p.isdigit() else p for x, _, p in (r.partition('.') for r in rehacer) if x == str(n + 1)]
            if str(n) not in hechos and (not solo_temas or n + 1 in solo_temas):
                if str(n) in a_medias:
                    print(f'  [{self.nombre}] el tema {n + 1} se quedó a medias: se sigue por donde iba', flush=True)
                hechos[str(n)] = self._redactar_tema(temas, n, a_medias.get(str(n)), antes=antes)
                self.en_curso = {}
                self._guardar(hechos, temas)
            elif str(n) in hechos and solo:
                self._redactar_tema(temas, n, hechos[str(n)], solo, antes)
                hechos[str(n)].pop('revision', None)
                hechos[str(n)].pop('revisado', None)  # hay texto nuevo: la revisión externa que tuviera ya no vale
                hechos[str(n)].pop('repasado', None)
            elif str(n) not in hechos:
                continue
            h = hechos[str(n)]
            if not modelo.REVISION and ('revision' not in h or 'repasado' not in h):
                self._sin_revision(n, h)
                self._guardar(hechos, temas)
                self._montar(hechos, temas)
            if 'revision' not in h:
                self._guardar(hechos, temas)
                self._montar(hechos, temas)
                self._copiar_sin_revisar(n, h)
                print(f'  [{self.nombre}] revisión del tema {n + 1} (redacta {modelo.MODELO}; buscan {modelo.BUSCADOR} y {modelo.REVISOR}; decide {modelo.REVISOR})...', flush=True)
                self._revisar_tema(temas, n, h)
                self._guardar(hechos, temas)
            if 'repasado' not in h and (not solo_temas or n + 1 in solo_temas):
                self._repasar(temas, n, h, antes)
                self._guardar(hechos, temas)
            if (completar or h.get('por_completar')) and (not solo_temas or n + 1 in solo_temas):
                cambiado = self._completar_hecho(temas, n, h, antes)
                if h.pop('por_completar', None) or cambiado:
                    self._guardar(hechos, temas)
            if propias := [x for x in notas if x['apartado'].split('.')[0] == str(n + 1)]:
                t0 = time.time()
                hechas = notas_md.aplicar(f"Certificado «{self.cert['nombre']}», {self.bloque['nombre']}, tema «{temas[n]['titulo']}».", h, temas[n]['titulo'], n, propias)
                print(f'  [{self.nombre}] notas del tema {n + 1}: {hechas} de {len(propias)} aplicadas, {time.time() - t0:.0f} s', flush=True)
                self._guardar(hechos, temas)
        if len(hechos) == len(temas) > 1:
            self._mirar_en_la_unidad(hechos)
        doc = self._montar(hechos, temas)
        print(f"[{self.nombre}] {self.ruta.name}: {len(hechos)} de {len(temas)} temas, {doc.comentarios} comentarios en el documento", flush=True)
        self._resumir(hechos, time.time() - inicio)

    def _resumir(self, hechos, segundos):
        """Lo que queda sin cubrir del programa oficial, junto y al final."""
        todos = [(q, x) for _, h in sorted(hechos.items(), key=lambda p: int(p[0])) for q in ('contenidos', 'criterios') for x in h.get(q, [])]
        cuenta = lambda q: f"{sum(x['estado'] == 'cubierto' for c, x in todos if c == q)} de {sum(c == q for c, _ in todos)}"
        print(f"[{self.nombre}] RESUMEN: contenidos {cuenta('contenidos')}, criterios {cuenta('criterios')}. Tiempo de esta ejecución: {int(segundos // 3600)} h {int(segundos % 3600 // 60)} min", flush=True)
        for _, x in todos:
            if x['estado'] != 'cubierto':
                print(f"   INCOMPLETO {x['codigo']}: {x['que_falta'][:260]}{' (sin fuente comprobada: hay que añadirla)' if x.get('sin_fuente') else ''}", flush=True)
        for n, h in hechos.items():
            for q in h.get('sin_comprobar', []):
                print(f'   SIN COMPROBAR {q} del tema {int(n) + 1}', flush=True)
