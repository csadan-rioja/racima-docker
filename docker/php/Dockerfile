FROM php:8.2-fpm

# Instalar dependencias del sistema y poppler-utils para pdftotext
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    poppler-utils \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Instalar extensiones PHP
RUN docker-php-ext-install \
    pdo \
    pdo_mysql \
    mysqli \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip \
    fileinfo

# Configurar directorio de trabajo
WORKDIR /var/www/html

# Crear directorio de uploads con permisos
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Usuario
USER www-data

EXPOSE 9000

CMD ["php-fpm"]
