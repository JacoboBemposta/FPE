# RedFPE: instrucciones para Claude

Contestar siempre en español.

## Antes de empezar
La memoria detallada está en `~/.claude/projects/D--xampp-htdocs-FPE/memory/`. Es la misma desde la terminal y desde VS Code si se abre esta carpeta. Si su índice (`MEMORY.md`) no está ya en el contexto, leerlo. Para seguir con el material didáctico, leer primero el traspaso, que es su primera entrada.

## Material didáctico: quién redacta y quién revisa
Norma general para todos los certificados:

- **Por debajo del 80 % de consumo** (sesión o semana) redacta Claude Haiku.
- **Desde el 80 %**, aunque se llegue al 100 %, redacta Qwen sin parar.
- **Opus revisa y corrige todo** antes de publicarlo, lo escriba Haiku o Qwen. Para al 90 % y sigue cuando se renueva el consumo. Lo que no está corregido no se sube.
- **Haiku vuelve solo al empezar un tema nuevo** y con la renovación confirmada. El tema que empieza Qwen lo acaba Qwen.
- **Lo que termina Qwen no se vuelve a redactar con Haiku.** Lo corrige Opus directamente, aunque haya que cambiar mucho.
- Lo que Opus no pueda comprobar se marca en el Word con un comentario que empiece por «Sin verificar:».

El relevo lo hace `agentes/consumo.py 80` (ver el README). El tope del 90 % no lo impone el programa: hay que mirar `/usage` antes de revisar.

## Publicar
- Commit, push y despliegue, solo cuando los pida el usuario.
- El repositorio es público: no escribir en él claves, direcciones de servidores ni datos personales.
