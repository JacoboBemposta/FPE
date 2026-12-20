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
