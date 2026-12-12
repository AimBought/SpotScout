FROM php:8.3.37-fpm-alpine3.24

COPY --from=composer:2.10.3 /usr/bin/composer /usr/bin/composer

WORKDIR /app

RUN apk add --no-cache \
        zlib \
        libzip \
        libpng \
        libjpeg-turbo \
        postgresql-libs \
    && apk add --no-cache --virtual .build-deps \
        zlib-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        postgresql-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        opcache \
        zip \
        gd \
        bcmath \
        pgsql \
        pdo_pgsql \
    && apk del .build-deps

# Limity uploadu są równe client_max_body_size w nginx (32M). Każde żądanie przyjęte
# przez nginx trafia do aplikacji, która pilnuje właściwego limitu (5 MB na zdjęcie)
# i pokazuje czytelny komunikat walidacji.
# expose_php = Off: odpowiedzi nie zdradzają wersji PHP (brak nagłówka X-Powered-By).
# zend.exception_ignore_args = On: ślady stosu wyjątków nie zawierają wartości argumentów (np. haseł).
RUN { \
        echo 'memory_limit = 256M'; \
        echo 'upload_max_filesize = 32M'; \
        echo 'post_max_size = 32M'; \
        echo 'max_file_uploads = 20'; \
        echo 'expose_php = Off'; \
        echo 'zend.exception_ignore_args = On'; \
        echo 'display_errors = Off'; \
        echo 'display_startup_errors = Off'; \
        echo 'log_errors = On'; \
        echo 'error_reporting = E_ALL'; \
        echo 'error_log = /proc/self/fd/2'; \
    } > /usr/local/etc/php/conf.d/spotscout.ini

# Pakiety z composer.lock (te same wersje u każdego), razem z narzędziami deweloperskimi: obraz służy
# do pracy lokalnej, a PHPUnit uruchamia testy jednostkowe (composer test). Świeży wolumen php-vendor
# dostaje katalog vendor z obrazu; w istniejącym wolumenie pakiety instaluje `docker compose exec php composer install`.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --optimize-autoloader

# Punkt startowy usługi scheduler (zadanie cykliczne, crond z BusyBox). Na Windowsie (core.autocrlf) plik
# może mieć końce linii CRLF, z którymi sh go nie uruchomi, dlatego obraz dostaje kopię z końcami LF.
COPY docker/cron/start-cron.sh /usr/local/bin/start-cron
RUN sed -i 's/\r$//' /usr/local/bin/start-cron && chmod +x /usr/local/bin/start-cron

COPY . .
