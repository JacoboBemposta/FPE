# Despliegue en Oracle Cloud (Always Free)

1. Crear cuenta Oracle (región Madrid/Frankfurt), pasar a Pay As You Go, crear VM Ubuntu
   ARM (A1.Flex 2 OCPU / 12 GB), IP pública reservada y abrir 80/443 en la Security List.
2. `ssh ubuntu@IP` y ejecutar:
   `curl -fsSL https://raw.githubusercontent.com/JacoboBemposta/FPE/main/deploy/setup-server.sh -o setup-server.sh`
   `DOMAIN=redfpe.es bash setup-server.sh`
   (si el repo es privado, clónalo antes con una deploy key y ejecuta el script desde `deploy/`).
3. Editar `/var/www/redfpe/.env`, importar BD y copiar `pdfs/` y `storage/app/`.
4. `bash /var/www/redfpe/deploy/deploy.sh`
5. Cambiar el DNS (registros A) a la IP y ejecutar `sudo certbot --nginx -d redfpe.es -d www.redfpe.es`.
6. Correo: SMTP externo (puerto 587), Oracle bloquea el 25.
7. Backups externos: `rclone config` con un remoto llamado `backup`.

Actualizaciones posteriores: `bash deploy/deploy.sh`.

## Agentes de material didáctico

Las solicitudes de la portada (solo administrador) las atiende `redfpe-agentes.service`, que ejecuta `php artisan material:trabajar`.
Los agentes y los documentos están en `/opt/redfpe-agentes`, fuera de la web; `deploy.sh` actualiza allí el código.

El modelo no cabe en el servidor: lo presta un PC con Ollama mediante una conexión SSH que abre el propio PC (`agentes/tunel.py`).
Si el PC está apagado, el trabajo espera y después sigue por donde iba.

- **Servidor:** `sudo apt install openjdk-21-jre-headless python3-venv`; crear `/opt/redfpe-agentes` con `.venv` (`requirements.txt`) y
  `herramientas/languagetool`; `datos/` y `materiales/` deben ser de `www-data`; copiar `deploy/redfpe-agentes.service` a `/etc/systemd/system/` y activarlo.
- **Clave del PC:** en `~/.ssh/authorized_keys` del servidor, limitada a prestar el modelo y a recoger los documentos:
  `restrict,port-forwarding,permitlisten="127.0.0.1:11435",permitopen="127.0.0.1:1",command="/bin/bash /var/www/redfpe/deploy/entregar-material.sh" ssh-ed25519 …`
- **PC:** una tarea programada ejecuta `pythonw tunel.py` al iniciar sesión. Registro: `agentes/datos/tunel.log`.
- **Dónde queda cada documento:** `materiales/Familia profesional/Certificado/Módulo/Unidad formativa`, igual en los tres sitios: el servidor,
  la copia nocturna (`agentes-FECHA.tar.gz`, que se sube a Drive) y el PC, que recoge lo nuevo cada diez minutos (`agentes/copia.py`) sin borrar
  ni pisar lo que se haya corregido en él. La tabla `solicitudes_material` anota la carpeta, los archivos y cuándo empezó y terminó.
