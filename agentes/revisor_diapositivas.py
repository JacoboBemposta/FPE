"""Revisor de diapositivas: compara cada una con su texto del manual. Corrige lo que se confirma y deja un comentario en lo que no.

No ve lo que hizo el Presentador ni por qué: solo el resultado y el manual.
"""
import re

import modelo
import presentador
import textos
import gramatica
from redactor import peninsular

TXT = {'type': 'string'}
BUSCAR = {'type': 'object', 'required': ['errores'], 'properties': {'errores': {'type': 'array', 'maxItems': 6, 'items': {
    'type': 'object', 'required': ['fragmento', 'clase', 'cita', 'motivo', 'sustituir_por'], 'properties': {
        'fragmento': {'type': 'integer'}, 'clase': {'type': 'string', 'enum': ['cambia_el_sentido', 'regla_incompleta', 'lengua']},
        'cita': TXT, 'motivo': TXT, 'sustituir_por': TXT}}}}}
CONFIRMAR = {'type': 'object', 'required': ['comprobacion', 'hay_error', 'propuesta_correcta'], 'properties': {
    'comprobacion': TXT, 'hay_error': {'type': 'boolean'}, 'propuesta_correcta': {'type': 'boolean'}}}


def _campos(d):
    """(contenedor, clave) de cada texto propio de la diapositiva. Los ejercicios y las preguntas son copia del manual."""
    if d['tipo'] == 'caso':
        return [(d, k) for k in ('titulo', 'situacion', 'problema', 'accion', 'resultado') if d[k]]
    if 'elementos' not in d:
        return []
    return [(d, k) for k in ('titulo', 'entrada') if d.get(k)] + [(x, k) for x in d['elementos'] for k in ('titulo', 'texto')] + ([(d, 'cierre')] if d.get('cierre') else [])


def _preguntar(pedido, esquema, maximo):
    return modelo.conversar_json([{'role': 'user', 'content': pedido}], esquema, maximo=maximo, temperatura=0, modelo=modelo.REVISOR, piensa=modelo.PIENSA)


def _comentar(d, cita, motivo, propuesta=''):
    d.setdefault('comentarios', []).append({'cita': cita, 'motivo': motivo, 'propuesta': propuesta})


def _pegas(d, manual):
    return set(presentador.pegas(d, manual)) if 'elementos' in d else set()


class Revisor:
    def __init__(self, contexto):
        self.contexto, self.cambios, self.dudas, self.sin_revisar = contexto, [], 0, []

    def _duda(self, d, *datos):
        self.dudas += 1
        _comentar(d, *datos)

    def _probar(self, seccion, manual, d, c, k, e):
        """Pone la corrección si una segunda lectura la confirma y el programa no ve pegas; si no, deja un comentario."""
        cita, propuesta, motivo = e['cita'].strip(), peninsular(e['sustituir_por'].split('→')[-1].strip()), e['motivo'].strip()
        if re.sub(r'\bu (?=h?o)', 'o ', cita) == propuesta != cita:
            return None  # «u hoja» está bien: el modelo se equivoca con esta regla
        if not cita or c[k].count(cita) != 1 or propuesta == cita:
            return self._duda(d, cita or c[k], motivo, propuesta if propuesta != cita else '')
        viejo = c[k]
        try:
            r = _preguntar(textos.instruccion('revisor-diapositivas-confirmar', contexto=self.contexto, seccion=seccion, manual=manual, parrafo=viejo,
                                              original=cita, propuesta=propuesta, motivo=motivo), CONFIRMAR, 500)
        except modelo.SinRespuesta:
            r = {'hay_error': True, 'propuesta_correcta': False}
        if not r['hay_error']:  # las dos lecturas no coinciden: decide el docente
            if e['clase'] == 'lengua' and all(p in manual.lower() for p in re.findall(r'\w+', cita.lower())):
                return None  # dudaba de una palabra que el manual usa
            return self._duda(d, cita, motivo, propuesta)
        antes = _pegas(d, manual)
        c[k] = viejo.replace(cita, propuesta)
        raras = gramatica.palabras_raras(c[k]) - gramatica.palabras_raras(viejo + ' ' + manual) if gramatica.disponible() else set()
        if not propuesta or not r['propuesta_correcta'] or raras or _pegas(d, manual) - antes:
            c[k] = viejo
            return self._duda(d, cita, motivo, propuesta)
        self.cambios.append((cita, propuesta))

    def _raras(self, grupo, manual):
        """Palabras que ni el diccionario ni el manual conocen: no dependen de que el modelo las vea."""
        if not gramatica.disponible():
            return []
        sitios = [(d, c, k) for d in grupo for c, k in _campos(d)]
        conocidas = manual.lower()
        return [(*sitios[a['n']], a['mal']) for a in gramatica.avisos([c[k] for _, c, k in sitios])
                if a['regla'] == 'MORFOLOGIK_RULE_ES' and a['mal'].isalpha() and not a['mal'].isupper() and a['mal'].lower() not in conocidas]

    def revisar(self, diapositivas):
        """Revisa y corrige en su sitio las diapositivas de un tema."""
        for d in diapositivas:
            d.pop('comentarios', None)
        grupos = {}  # las que resumen el mismo texto se leen juntas
        for d in diapositivas:
            if _campos(d):
                grupos.setdefault((d['apartado'], d['notas']), []).append(d)
        for (apartado, notas), grupo in grupos.items():
            manual = notas.split('\n\n', 1)[-1]
            sitios = [(d, c, k) for d in grupo for c, k in _campos(d)]
            raras = self._raras(grupo, manual)
            pedido = textos.instruccion('revisor-diapositivas', contexto=self.contexto, seccion=apartado, manual=manual) + '\n'
            pedido += '\n'.join(f'[{i}] {c[k]}' for i, (_, c, k) in enumerate(sitios, 1))
            if raras:
                pedido += '\n\nEl diccionario no conoce estas palabras y tampoco están en el manual; señálalas si están mal: ' + ', '.join(sorted({p for *_, p in raras}))
            try:
                errores = _preguntar(pedido, BUSCAR, 2500)['errores']
            except modelo.SinRespuesta:
                self.sin_revisar.append(apartado)
                _comentar(grupo[0], grupo[0]['titulo'], 'El Revisor no ha podido comprobar las diapositivas de este apartado. Compáralas con el manual.')
                errores = []
            for e in errores:
                if 0 < e['fragmento'] <= len(sitios):
                    d, c, k = sitios[e['fragmento'] - 1]
                    if e['cita'].strip() and e['cita'].strip() not in c[k]:  # a veces se equivoca de número
                        d, c, k = next(((x, y, z) for x, y, z in sitios if e['cita'].strip() in y[z]), (d, c, k))
                    self._probar(apartado, manual, d, c, k, e)
            for d, c, k, palabra in raras:  # las que siguen ahí sin que nadie las haya señalado
                if palabra in c[k] and not any(palabra in x['cita'] for x in d.get('comentarios', [])):
                    self._duda(d, palabra, 'El diccionario no conoce esta palabra y no está en el manual. Comprueba si está bien escrita.')
