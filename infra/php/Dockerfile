FROM php:8.4-fpm-alpine

RUN apk add --no-cache git unzip libpq icu-libs icu-data-full \
    && apk add --no-cache --virtual .build-deps libpq-dev icu-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl bcmath pcntl \
    && apk del .build-deps

# upload: manter em sincronia com client_max_body_size do nginx.
# revalidate_freq=0: sem isso o PHP demora até 2s para enxergar arquivos editados.
RUN { \
      echo "upload_max_filesize = 10M"; \
      echo "post_max_size = 12M"; \
      echo "opcache.revalidate_freq = 0"; \
    } > "$PHP_INI_DIR/conf.d/dev.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
