"""Diapositivas a partir del manual en Word. Va aparte del Editor: primero se corrige el manual y después se presenta."""
import hashlib
import json
import time

import diapositivas
import lector
import reutilizar
from editor import BORRADORES
from presentador import Presentador
from revisor_diapositivas import Revisor


class Presentacion:
    def __init__(self, cert, modulo, bloque, carpeta, prueba=''):
        marca = f'_{prueba}' if prueba else ''
        self.cert, self.modulo, self.bloque = cert, modulo, bloque
        self.prueba = prueba
        self.manual = carpeta / f"{bloque['codigo']}_manual{marca}.docx"
        self.ruta = carpeta / f"{bloque['codigo']}_presentacion{marca}.pptx"
        self.guardadas = BORRADORES / cert['codigo'] / f"{bloque['codigo']}{marca}_diapositivas.json"
        self.borrador = BORRADORES / cert['codigo'] / f"{bloque['codigo']}{marca}.json"

    def _contexto(self):
        donde = f"módulo «{self.modulo['nombre']}»" + ('' if self.bloque is self.modulo else f", unidad formativa «{self.bloque['nombre']}»")
        return f"Certificado de profesionalidad «{self.cert['nombre']}» (nivel {self.cert['nivel']}), {donde}."

    @staticmethod
    def huella(tema):
        return hashlib.sha256(json.dumps(tema, ensure_ascii=False, sort_keys=True).encode()).hexdigest()

    def _guardar(self, hechas):
        self.guardadas.parent.mkdir(parents=True, exist_ok=True)
        self.guardadas.write_text(json.dumps(hechas, ensure_ascii=False, indent=1), encoding='utf-8')

    def _revisar(self, n, tema, hechas):
        """El Revisor compara las diapositivas del tema con el manual. Se guarda, para no repetirlo si no cambian."""
        t0, r = time.time(), Revisor(f"{self._contexto()} Tema «{tema['titulo']}».")
        r.revisar(hechas[str(n)]['diapositivas'])
        hechas[str(n)]['revisado'] = True
        print(f'  [Revisor] diapositivas del tema {n}: {len(r.cambios)} errores corregidos, {r.dudas} comentarios para el docente, {time.time() - t0:.0f} s'
              + (f"; SIN REVISAR: {', '.join(r.sin_revisar)}" if r.sin_revisar else '')
              + ''.join(f'\n      «{a}» -> «{b}»' for a, b in r.cambios), flush=True)
        self._guardar(hechas)

    def hacer(self, solo_temas=None):
        """Crea un Presentador por cada tema que haya cambiado desde la última vez. Devuelve si hay presentación."""
        if not self.manual.exists():
            return False
        temas, avisos = lector.leer(self.manual)
        print(f"[Presentación] {self.manual.name}: {len(temas)} temas" + ''.join(f'\n  AVISO: {a}' for a in avisos), flush=True)
        if not temas or any(not t['subtemas'] for t in temas):
            print('[Presentación] No se hacen: el Word tiene que conservar los estilos «Título 1» en los temas y «Título 2» en los apartados.')
            return True
        if dudas := sum(len(t['revision']['dudas']) for t in temas):
            print(f'  {dudas} avisos del Editor siguen sin resolver: esas frases y ejemplos no se proyectan', flush=True)
        originales = list(json.loads(self.borrador.read_text(encoding='utf-8'))['temas'].values()) if self.borrador.exists() else []
        hechas = json.loads(self.guardadas.read_text(encoding='utf-8')) if self.guardadas.exists() else {}
        if not hechas and not self.prueba:
            hechas, otro = reutilizar.presentacion(self.cert, self.bloque)
            if hechas:
                print(f'  hay diapositivas de este manual en {otro}: se aprovechan las de los temas que digan lo mismo', flush=True)
        nuevos = 0
        for n, t in enumerate(temas, 1):
            marca, previa = self.huella(t), hechas.get(str(n), {})
            if solo_temas and n not in solo_temas:
                if previa and previa['huella'] != marca:
                    print(f'  AVISO: el tema {n} ha cambiado en el Word y sus diapositivas no están al día', flush=True)
                continue
            if previa.get('huella') == marca:
                print(f'  tema {n}: sin cambios, se aprovechan sus diapositivas', flush=True)
                if not previa.get('revisado'):
                    nuevos += 1
                    self._revisar(n, t, hechas)
                continue
            t0 = time.time()
            nuevas = lector.anadidas(t, originales) if originales else []
            if nuevas:
                print(f'  tema {n}: {len(nuevas)} frases añadidas por el docente, tienen que salir en las diapositivas', flush=True)
            with Presentador(self._contexto(), t['titulo']) as p:
                print(f'  [{p.nombre} {n}] creado', flush=True)
                nuevos += 1
                hechas[str(n)] = {'huella': marca, 'diapositivas': p.presentar(n, t, t, nuevas)}
                print(f"  [{p.nombre} {n}] {len(hechas[str(n)]['diapositivas'])} diapositivas, {time.time() - t0:.0f} s; entregado y destruido"
                      + ''.join(f'\n      {a}' for a in p.avisos), flush=True)
            self._guardar(hechas)
            self._revisar(n, t, hechas)
        listas = [hechas[str(n)]['diapositivas'] for n in range(1, len(temas) + 1) if str(n) in hechas]
        firma = hashlib.sha256(json.dumps(listas, ensure_ascii=False).encode()).hexdigest()
        if self.ruta.exists() and not nuevos and hechas.get('montada') == firma:
            print(f'[Presentación] {self.ruta.name} ya está al día; no se toca.')
        elif listas:
            if self.ruta.exists() and lector.huella(self.ruta) != hechas.get('pptx'):  # retocada a mano: no se pierde
                aparte = self.ruta.with_name(f'{self.ruta.stem}_anterior_{time.strftime("%Y%m%d_%H%M%S")}.pptx')
                self.ruta.rename(aparte)
                print(f'[Presentación] La presentación que había está guardada como {aparte.name}', flush=True)
            print(f'[Presentación] {self.ruta.name}: {diapositivas.montar(self.cert, self.bloque, listas, self.ruta)} diapositivas de {len(listas)} de {len(temas)} temas', flush=True)
            hechas.update(pptx=lector.huella(self.ruta), montada=firma)
            self.guardadas.write_text(json.dumps(hechas, ensure_ascii=False, indent=1), encoding='utf-8')
        return True
