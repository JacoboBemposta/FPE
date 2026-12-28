"""Revisión de los ejemplos: el revisor sigue la historia paso a paso y señala lo que no cuadra."""
import correccion
import fuentes
import modelo
import soluciones

TXT = {'type': 'string'}
ESQUEMA = {'type': 'object', 'required': ['comprobaciones', 'errores'], 'properties': {
    'comprobaciones': {'type': 'array', 'minItems': 1, 'maxItems': 10, 'items': {'type': 'object', 'required': ['que_dice', 'comprobacion', 'cuadra'], 'properties': {
        'que_dice': TXT, 'comprobacion': TXT, 'cuadra': {'type': 'boolean'}}}},
    'errores': {'type': 'array', 'maxItems': 4, 'items': {'type': 'object', 'required': ['cita', 'motivo', 'sustituir_por'], 'properties': {
        'cita': TXT, 'motivo': TXT, 'sustituir_por': TXT}}}}}


def revisar_ejemplo(contexto, seccion, explicado, bloque, fuente):
    """Corrige en su sitio lo que se confirma. Devuelve (cambios, dudas)."""
    errores = soluciones._pedir('revisor-ejemplo', ESQUEMA, 3000, contexto=contexto, seccion=seccion, explicado=explicado,
                                ejemplo=bloque['texto'], referencia=correccion._referencia(fuente))['errores']
    cambios, dudas = [], []
    for x in errores:
        antes, despues = x['cita'].strip(), x['sustituir_por'].strip()
        if antes and antes == despues:
            continue
        ficha = {'seccion': f'Ejemplo de {seccion}', 'antes': antes, 'despues': despues or 'sin propuesta', 'motivo': x['motivo'], 'propone': modelo.REVISOR}
        if not antes or antes not in bloque['texto']:  # no se puede señalar la frase: el aviso va en todo el ejemplo
            dudas.append({**ficha, 'antes': bloque['texto'], 'motivo': f"{x['motivo']} Se refiere a: «{antes}»."})
            continue
        razon = ''
        if despues and bloque['texto'].count(antes) == 1 and len(despues) <= 1.6 * len(antes) + 60:
            vale, razon = correccion.confirmar(contexto, ficha['seccion'], bloque['texto'], antes, despues, fuente, modelo.REVISOR)
            if vale:
                bloque['texto'] = bloque['texto'].replace(antes, despues)
                cambios.append(ficha)
                continue
        dudas.append({**ficha, 'descarte': razon})
    # Una corrección posterior puede haber cambiado la frase de un aviso: entonces el aviso va en todo el ejemplo.
    for d in dudas:
        if d['antes'] not in bloque['texto']:
            d['antes'] = bloque['texto']
    return cambios, dudas


def revisar(contexto, tema, titulo_tema):
    cambios, dudas, fallos = [], [], []
    for s in tema['subtemas']:
        titulo = s['titulo'] or titulo_tema
        fuente = fuentes.para(titulo, titulo_tema)[1]
        for b in s['ejemplo']:
            try:
                c, d = revisar_ejemplo(contexto, titulo, soluciones._explicado(s), b, fuente)
            except modelo.FALLO as fallo:
                modelo.anotar(fallo, titulo)
                fallos.append(f'Ejemplo de {titulo}')
                continue
            cambios += c
            dudas += d
    return cambios, dudas, fallos
