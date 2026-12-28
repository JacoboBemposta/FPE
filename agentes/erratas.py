"""Erratas evidentes del BOE que el manual no debe heredar: «bra viva» por «obra viva».

Es una lista cerrada, no un corrector: solo hay palabras que no existen o expresiones inequívocas, sacadas de comparar
los decretos entre sí. Buscarlas de forma automática estropearía términos correctos poco frecuentes (ayustar, baos, roda).
El programa oficial que se entrega aparte conserva el texto del BOE tal como está publicado.
"""
import re

LISTA = dict(x.split('=') for x in """
bra viva=obra viva|actuadotes=actuadores|almaceramiento=almacenamiento|analisis=análisis|anganche=enganche|aplicaoos=aplicados
arquitecuturas=arquitecturas|artifical=artificial|asilamiento=aislamiento|atmosfera=atmósfera|averias=averías
bibilotecas=bibliotecas|biológoco=biológico|característicasm=características|carácterísticas=características|cervaza=cerveza
circustancias=circunstancias|concelación=congelación|contaminaciónes=contaminaciones|correción=corrección|debastado=desbastado
desarrolo=desarrollo|domoticos=domóticos|dosifcación=dosificación|electrico=eléctrico|eletrotécnico=electrotécnico
escenografico=escenográfico|esstablecidos=establecidos|estandar=estándar|ffitosanitarios=fitosanitarios|frigorificas=frigoríficas
funcionamento=funcionamiento|fundicion=fundición|físicoquímicas=fisicoquímicas|garantia=garantía|hadware=hardware|hidraulicas=hidráulicas
hidraulicos=hidráulicos|higienico=higiénico|homogenidad=homogeneidad|identificaión=identificación|indentificación=identificación
informatico=informático|infraestruturas=infraestructuras|integracion=integración|intefaces=interfaces|intenrnacional=internacional
interrruptores=interruptores|intoxicaciónes=intoxicaciones|intraestructuras=infraestructuras|manteniemiento=mantenimiento
mediambientales=medioambientales|mediombiental=medioambiental|menus=menús|metodos=métodos|micorricicos=micorrícicos
microrrización=micorrización|modulos=módulos|organolécticas=organolépticas|orientacion=orientación|parametros=parámetros
pellests=pellets|planificacion=planificación|polispastos=polipastos|radiaciónes=radiaciones|reposteria=repostería
reproduccción=reproducción|rurall=rural|sguridad=seguridad|soladura=soldadura|sotware=software|stoks=stocks|sujección=sujeción
supervisón=supervisión|susbstratos=substratos|telefonia=telefonía|undad=unidad|variablidad=variabilidad|vinficación=vinificación
vinificacón=vinificación|volúmen=volumen
""".strip().replace('\n', '|').split('|'))
BUSCA = re.compile(r'(?<!\w)(' + '|'.join(map(re.escape, LISTA)) + r')(?!\w)', re.I)


def corregir(texto):
    def cambio(m):
        bien = LISTA[m[1].lower()]
        return bien.upper() if m[1].isupper() else bien[0].upper() + bien[1:] if m[1][0].isupper() else bien
    return BUSCA.sub(cambio, texto)


def sin_erratas(dato):
    """Copia de un módulo o unidad del BOE con todos sus textos corregidos. El original no se toca."""
    if isinstance(dato, str):
        return corregir(dato)
    if isinstance(dato, dict):
        return {k: v if k == 'codigo' else sin_erratas(v) for k, v in dato.items()}
    if isinstance(dato, list):
        return [sin_erratas(x) for x in dato]
    return dato
