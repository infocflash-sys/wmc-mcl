# Imagen de desarrollo de WMS MCL: PHP 8.4 (Laravel 13 exige PHP >= 8.3) + extensiones para MariaDB.
FROM php:8.4-cli

# pdo_mysql: acceso a MariaDB. intl: formato de numeros/fechas. zip/bcmath/pcntl: usados por Laravel y paquetes.
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev \
 && docker-php-ext-install pdo_mysql intl zip bcmath pcntl \
 && rm -rf /var/lib/apt/lists/*

# Composer dentro de la imagen: es la herramienta obligatoria para instalar las dependencias PHP del proyecto.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Servidor de desarrollo integrado de Laravel.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
