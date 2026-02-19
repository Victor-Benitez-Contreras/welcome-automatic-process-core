# Instrucciones de Despliegue en AWS

Este proyecto requiere persistencia de datos para la base de datos SQLite y los logs. Siga estas instrucciones para desplegar correctamente.

## 1. Requisitos del Contenedor

El contenedor expone el puerto **80**. Debe mapearse al puerto deseado en el host (ej. 80 o 8080).

## 2. Volúmenes (¡CRÍTICO!)

La aplicación guarda datos en `/var/www/html/api/data`. **Es obligatorio montar un volumen persistente en esta ruta** para evitar la pérdida de datos (usuarios, logs, estado de envíos) cada vez que se actualice el contenedor.

### Ejemplo `docker run`:
```bash
docker run -d \
  -p 80:80 \
  -v welcome_email_data:/var/www/html/api/data \
  --name welcome-email-app \
  welcome-email-image:latest
```

### Ejemplo `docker-compose.yml` (Producción):
```yaml
version: '3.8'
services:
  web:
    image: welcome-email-image:latest
    ports:
      - "80:80"
    volumes:
      - welcome_email_data:/var/www/html/api/data
    restart: always

volumes:
  welcome_email_data:
```

## 3. Variables de Entorno

Para que el envío de correos funcione en producción, **DEBE** configurar la siguiente variable de entorno:

- `MANDRILL_API_KEY`: La clave API de Mandrill/Mailchimp.

### Ejemplo `docker run`:
```bash
docker run -d ... -e MANDRILL_API_KEY=su_clave_api ...
```

### Ejemplo `docker-compose.yml`:
```yaml
environment:
  - MANDRILL_API_KEY=${MANDRILL_API_KEY}
```

## 5. Tareas Programadas (Cron Jobs)

Se recomienda configurar un cron job externo (o en el host) para realizar backups mensuales de la base de datos:

- **Frecuencia**: Mensual (ej. día 1 de cada mes).
- **Endpoint**: `GET /api/cron_jobs/cleanup.php?token=cleanup_secret_2026`
- **Acción**: Genera una copia de la base de datos en `api/data/backups/`.

```bash
# Ejemplo Crontab
0 0 1 * * curl "http://localhost:8080/api/cron_jobs/cleanup.php?token=cleanup_secret_2026"
```
