FROM php:7.3-apache

# Fix for EOL Debian Stretch/Buster if necessary
# (Try default first, if it fails we might need to change sources.list)

# 1. Instalar dependencias del sistema y extensiones de PHP necesarias
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_sqlite zip json

# 2. Habilitar mod_rewrite de Apache (crucial para los .htaccess de la API)
RUN a2enmod rewrite

# 3. Configurar el directorio de trabajo
WORKDIR /var/www/html

# 4. Ajustar permisos para que PHP pueda escribir en la base de datos SQLite
# Es vital que la carpeta api/data tenga permisos de escritura si el volumen se monta
RUN chown -R www-data:www-data /var/www/html

# 5. Exponer el puerto estándar
EXPOSE 80
