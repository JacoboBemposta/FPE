"""Ejercicios de buscar errores: el redactor escribe líneas correctas y este programa las estropea.

Así cada error es real y la solución es exacta. El azar es fijo (depende del texto), para que
un mismo ejercicio salga siempre igual.
"""
import random
import re

SIGLAS = 'DNI NIF NIE IVA CIF ITV PVP ONG IRPF ERTE'.split()
ABREVIATURAS = 'pág tel avda Sr Sra Dr Dra núm Avda Tel'.split()
UNIDADES = 'kg km cm g h'.split()
FECHAS = 'lunes martes miércoles jueves viernes sábado domingo enero febrero marzo abril mayo junio julio agosto septiembre octubre noviembre diciembre'.split()
SIN_TILDE = str.maketrans('áéíóú', 'aeiou')
_S, _A, _U, _F = '|'.join(SIGLAS), '|'.join(ABREVIATURAS), '|'.join(UNIDADES), '|'.join(FECHAS)

# (nombre del error, dónde puede ir, cómo queda)
ORTOGRAFIA = [
    ('La sigla no lleva puntos', rf'\b(?:{_S})\b', lambda t: '.'.join(t) + '.'),
    ('La sigla va en mayúsculas', rf'\b(?:{_S})\b', str.lower),
    ('Falta el punto de la abreviatura', rf'\b(?:{_A})\.', lambda t: t[:-1]),
    ('La abreviatura de «calle» lleva barra, no punto', r'\bc/(?= )', lambda t: 'c/.'),
    ('El símbolo no lleva punto ni plural', rf'(?<=\d )(?:{_U})\b(?!\.|$)', lambda t: t + 's' if t in ('kg', 'km', 'cm') else t + '.'),
    ('Falta la tilde', r'\b\w{3,}(?:ción|sión)\b|\b[A-ZÁÉÍÓÚ]\w*[áéíóú]\w*(?:ez|es|a|n)\b', lambda t: t.translate(SIN_TILDE)),
    ('Los días y los meses van en minúscula', rf'(?<=\w )(?:{_F})\b', str.capitalize),
    ('El nombre propio lleva mayúscula inicial', r'(?:(?<=[a-záéíóúñ,] )|(?<=Sr\. )|(?<=Sra\. )|(?<=Dr\. )|(?<=Dra\. ))[A-ZÁÉÍÓÚ][a-záéíóúñ]{3,}(?:ez|ía|as|os)\b', str.lower),
    ('Sobra el espacio antes de la coma', r'(?<=\w), ', lambda t: ' , '),
    ('Falta el espacio después de la coma', r'(?<=[a-záéíóúñ]), (?=[a-zA-Z])', lambda t: ','),
]


def _cambiar(t, i):
    return t[:i] + t[i + 1] + t[i] + t[i + 2:]


def _cifras(t, azar, tipo):
    sitios = [i for i in range(len(t) - 1) if t[i].isdigit() and t[i + 1].isdigit() and t[i] != t[i + 1]]
    if not sitios:
        return None
    i = azar.choice(sitios)
    return {'Cifras intercambiadas': _cambiar(t, i), 'Cifra omitida': t[:i] + t[i + 1:], 'Cifra repetida': t[:i] + t[i] + t[i:]}[tipo]


def _letras(t, azar):
    sitios = [i for m in re.finditer(r'\b[A-ZÁÉÍÓÚ][a-záéíóúñ]{4,}\b', t) for i in range(m.start() + 1, m.end() - 1) if t[i] != t[i + 1]]
    return _cambiar(t, azar.choice(sitios)) if sitios else None


def _repartir(lineas, tipos, estropear, cuantos):
    """Un error por línea como mucho y tipos variados. Devuelve [{linea, mal, bien, tipo}]."""
    azar = random.Random('|'.join(lineas))
    orden, tipos, hechos = azar.sample(range(len(lineas)), len(lineas)), azar.sample(tipos, len(tipos)), []
    usados = set()
    for n in orden:
        for t in sorted(tipos, key=lambda t: t in usados):
            if len(hechos) < cuantos and (mal := estropear(lineas[n], t, azar)) and mal != lineas[n]:
                hechos.append({'linea': n + 1, 'mal': mal, 'bien': lineas[n], 'tipo': t})
                usados.add(t)
                break
    return sorted(hechos, key=lambda x: x['linea'])


def cotejo(lineas):
    """Errores de grabación: solo se ven comparando con el original."""
    tipos = ['Cifras intercambiadas', 'Cifra omitida', 'Cifra repetida', 'Letras intercambiadas']
    return _repartir(lineas, tipos, lambda l, t, z: _letras(l, z) if t.startswith('Letras') else _cifras(l, z, t), max(3, len(lineas) * 5 // 8))


def ortografia(lineas):
    reglas = {n: (p, f) for n, p, f in ORTOGRAFIA}

    def estropear(l, t, azar):
        p, f = reglas[t]
        if not (sitios := list(re.finditer(p, l))):
            return None
        m = azar.choice(sitios)
        return l[:m.start()] + f(m[0]) + l[m.end():]
    return _repartir(lineas, list(reglas), estropear, max(3, len(lineas) * 5 // 8))


MAL = re.compile(rf'\b(?:[A-Z]\.){{2,}}|\b(?:{"|".join(SIGLAS).lower()})\b|\b(?:pág|tel|avda|Sr|Sra|Dra|núm)\b(?!\.)|c/\.| ,|,(?=[a-zA-Z])|\b(?:kg|km|cm)s\b|'
                 rf'(?<=\d )(?:{_U})\.(?! |$)|(?<=[a-z] )(?:{"|".join(x.capitalize() for x in FECHAS)})\b')


def dudosas(lineas):
    """Líneas que el redactor ha entregado ya con un error: estropearían la solución."""
    return [l for l in lineas if MAL.search(l)]
