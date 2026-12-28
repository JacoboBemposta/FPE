"""Repaso del Editor: segunda opinión sobre los avisos que quedaron sin resolver y ejercicios nuevos en lugar de los defectuosos.

En la revisión, quien decide mira la frase sin saber qué se le reprocha, y a veces la da por buena estando mal.
Aquí lee también el motivo, lo comprueba y, si es cierto, corrige. Un enunciado defectuoso no se retoca:
el Redactor hace otro ejercicio completo y se revisa desde cero.
"""
import controles
import correccion
import fuentes
import gramatica
import modelo
import notas
import soluciones
import textos as textos_md

INTENTOS = 3


def opinar(contexto, seccion, parrafo, cita, motivo, fuente):
    """(texto corregido o '', si hay error, razón)."""
    try:
        r = correccion._preguntar(textos_md.instruccion('revisor-nota', contexto=contexto, seccion=seccion, referencia=correccion._referencia(fuente),
                                                        parrafo=parrafo, cita=cita, nota=motivo), notas.ESQUEMA, 2500, modelo.REVISOR)
        nuevo, razon = r['sustituir_por'].strip(), r['comprobacion']
        if not r['hay_error']:
            return '', False, razon
        if not nuevo or nuevo == cita:
            return '', True, razon
        if gramatica.disponible() and (raras := {p for p in gramatica.palabras_raras(nuevo) if p not in f'{cita}\n{parrafo}'.lower()}):
            return '', True, f"la corrección mete palabras que no existen: {', '.join(sorted(raras))}"
        vale, nota = correccion.aprobar(contexto, seccion, parrafo, cita, nuevo, motivo, fuente, modelo.REVISOR)
        return (nuevo, True, razon) if vale else ('', True, nota)
    except modelo.FALLO:
        return '', False, 'sin respuesta clara'


def textos(contexto, h, titulo_tema):
    """Avisos sobre explicaciones y ejemplos. Devuelve (corregidos, los que siguen pendientes)."""
    rev, quedan, hechos = h['revision'], [], 0
    for d in rev['dudas']:
        if d.get('propone') == 'diccionario' or d.get('clase'):
            quedan.append(d)
            continue
        huecos = [(sec, c, k, ap) for sec, sitios, ap in correccion.huecos(h) for c, k in sitios if sec == d['seccion']]
        sitios, movido = [x for x in huecos if d['antes'] in x[1][x[2]]], False
        if not sitios and d['seccion'].startswith('Ejemplo de ') and huecos:  # otra corrección cambió la frase: se mira el ejemplo entero
            sitios, movido = huecos[:1], True
            d = {**d, 'antes': huecos[0][1][huecos[0][2]]}
        if not sitios:
            continue
        sec, c, k, apartado = sitios[0]
        nuevo, error, razon = opinar(contexto, sec, c[k], d['antes'], d['motivo'], fuentes.para(apartado, titulo_tema)[1])
        if nuevo and c[k].count(d['antes']) == 1:
            c[k] = c[k].replace(d['antes'], nuevo)
            rev['cambios'].append({**d, 'despues': nuevo, 'repaso': True})
            hechos += 1
            print(f"      corregido en «{sec[:50]}»: «{d['antes'][:90]}» → «{nuevo[:130]}»", flush=True)
        elif error or not movido:
            quedan.append({**d, 'descarte': razon})
    rev['dudas'] = quedan
    return hechos


def _resolver(contexto, titulo, e, dudas, fuente):
    """Corrige las soluciones que se puedan. Devuelve (cambios, errores confirmados sin arreglar, avisos que no se confirman)."""
    cambios, malas, dudosas = [], [], []
    for d in dudas:
        nuevo, error, razon = opinar(contexto, f'Ejercicio de {titulo}', notas._parrafo(e, e, None, None), d['antes'], d['motivo'], fuente)
        sitios = [i for i, x in enumerate(e['solucion']) if d['antes'] in x]
        if nuevo and d['donde'] == 'solucion' and len(sitios) == 1 and e['solucion'][sitios[0]].count(d['antes']) == 1:
            e['solucion'][sitios[0]] = e['solucion'][sitios[0]].replace(d['antes'], nuevo)
            cambios.append({**d, 'despues': nuevo, 'repaso': True})
        else:
            (malas if error else dudosas).append({**d, 'descarte': razon})
    return cambios, malas, dudosas


def ejercicios(contexto, h, titulo_tema, pedir, solo=None):
    """`pedir(k, i, ejercicio, motivos)` encarga otro ejercicio: (ejercicio, pegas). `solo`: títulos que se miran. Devuelve (soluciones corregidas, rehechos, sin arreglar)."""
    rev, corregidos, rehechos, pendientes = h['revision'], 0, 0, 0
    sol = rev['soluciones']
    for k, s in enumerate(h['subtemas']):
        titulo = s['titulo'] or titulo_tema
        fuente, explicado = fuentes.para(titulo, titulo_tema)[1], soluciones._explicado(s)
        for i, e in enumerate(s['ejercicios']):
            if e['tipo'] != 'caso' or (solo is not None and e['titulo'] not in solo):
                continue
            suyas = [d for d in sol['dudas'] if d['ejercicio'] == e['titulo'] and d['seccion'] in (titulo, f'Ejercicio de {titulo}')]
            sol['dudas'] = [d for d in sol['dudas'] if not any(d is x for x in suyas)]
            if e['titulo'] in rev['sin_revisar']:
                try:
                    c, d = soluciones.revisar_ejercicio(contexto, titulo, explicado, e, fuente)
                    sol['cambios'] += c
                    suyas += d
                    rev['sin_revisar'].remove(e['titulo'])
                except modelo.FALLO:
                    pass
            rotos = controles.estructura(e)
            c, malas, dudosas = _resolver(contexto, titulo, e, suyas, fuente)
            sol['cambios'] += c
            corregidos += len(c)
            if not malas and not rotos:
                sol['dudas'] += dudosas
                continue
            motivos = [*rotos, *(d['motivo'] for d in malas)]
            print(f"      ejercicio defectuoso en «{titulo[:50]}»: «{e['titulo'][:60]}»: {' / '.join(motivos)[:260]}", flush=True)
            mejor, faltas = None, len(motivos)
            for _ in range(INTENTOS):
                nuevo, pegas = pedir(k, i, e, motivos)
                if not nuevo:
                    continue
                try:
                    c, d = soluciones.revisar_ejercicio(contexto, titulo, explicado, nuevo, fuente)
                except modelo.FALLO:
                    continue
                c2, malas2, dudosas2 = _resolver(contexto, titulo, nuevo, d, fuente)
                ahora = len(malas2) + len(pegas)
                if ahora < faltas:
                    mejor, faltas = (nuevo, [*c, *c2], [*malas2, *dudosas2]), ahora
                if not ahora:
                    break
                motivos = [*pegas, *(x['motivo'] for x in malas2)]
                print(f"        el nuevo tampoco vale: {' / '.join(motivos)[:220]}", flush=True)
            if not mejor:
                sol['dudas'] += [*malas, *dudosas]
                pendientes += 1
                print('        se queda el anterior, con su aviso', flush=True)
                continue
            nuevo, cambios, avisos = mejor
            if gramatica.disponible():
                sitios = [(nuevo, 'situacion'), *((nuevo[q], j) for q in ('datos', 'tareas', 'solucion') for j in range(len(nuevo[q])))]
                f, a = gramatica.corregir([(f'Ejercicio de {titulo}', c, q) for c, q in sitios])
                rev['cambios'] += f
                rev['dudas'] += a
            s['ejercicios'][i] = nuevo
            sol['cambios'] += cambios
            sol['dudas'] += avisos
            rehechos += 1
            pendientes += bool(faltas)
            print(f"        sustituido por «{nuevo['titulo'][:70]}»{f', con {faltas} avisos' if faltas else ''}", flush=True)
        if not any(controles.estructura(e) for e in s['ejercicios'] if e['tipo'] == 'caso'):
            s['pegas'] = [p for p in s['pegas'] if 'debe tener una solución por tarea' not in p]
    return corregidos, rehechos, pendientes


def limpiar(h):
    """Quita los avisos del diccionario sobre palabras que ya no están."""
    todo = '\n'.join(c[k] for f in (correccion.huecos, correccion.huecos_casos, correccion.huecos_preguntas) for _, sitios, _ in f(h) for c, k in sitios)
    todo += '\n'.join(x for s in h['subtemas'] for e in s['ejercicios'] for x in e['datos'])
    h['revision']['dudas'] = [d for d in h['revision']['dudas'] if d.get('propone') != 'diccionario' or d['antes'] in todo]
