FROM php:8.1-apache

# Instala dependencias del sistema en un solo RUN para minimizar capas
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
        libxml2-dev \
        libcurl4-openssl-dev \
        libonig-dev \
        gettext \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_mysql \
        mysqli \
        gd \
        intl \
        mbstring \
        zip \
        curl \
        xml \
        gettext \
    && a2enmod rewrite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Habilita AllowOverride para que funcione el .htaccess de RosarioSIS
RUN echo '<Directory /var/www/html>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-enabled/rosariosis.conf

# Configura PHP: tiempo de ejecución, memoria, variables
RUN echo "max_execution_time = 240\n\
max_input_vars = 4000\n\
memory_limit = 512M\n\
session.gc_maxlifetime = 3600\n\
upload_max_filesize = 50M\n\
post_max_size = 51M" > /usr/local/etc/php/conf.d/rosariosis.ini

WORKDIR /var/www/html
