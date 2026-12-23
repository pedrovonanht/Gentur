# Imagem de DESENVOLVIMENTO do serviço "app": PHP-FPM + Composer.
# O front (Vite/Tailwind) roda em outro serviço, com a imagem oficial do Node.
FROM php:8.4-fpm-alpine

# Pacotes que ficam na imagem:
#   git, unzip  -> usados pelo Composer
#   libpq       -> cliente do Postgres (runtime do pdo_pgsql)
#   icu-libs    -> runtime da ext-intl
#   icu-data-full -> dados de todos os locales; sem ele o Alpine só tem inglês
#                    e Number::currency(40, 'BRL', 'pt_BR') sai "R$40.00" em vez de "R$ 40,00"
# Pacotes "-dev" só existem durante a compilação das extensões e são removidos depois.
RUN apk add --no-cache git unzip libpq icu-libs icu-data-full \
    && apk add --no-cache --virtual .build-deps libpq-dev icu-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl bcmath pcntl \
    && apk del .build-deps

# Ajustes de desenvolvimento:
#  - upload_max_filesize/post_max_size: foto de perfil do motorista. Mantenha em
#    sincronia com o client_max_body_size do nginx (infra/nginx/default.conf).
#  - opcache.revalidate_freq=0: por padrão o PHP só relê um arquivo alterado a cada 2s,
#    então a edição de uma rota/controller pode "não pegar" logo após salvar.
RUN { \
      echo "upload_max_filesize = 10M"; \
      echo "post_max_size = 12M"; \
      echo "opcache.revalidate_freq = 0"; \
    } > "$PHP_INI_DIR/conf.d/dev.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
