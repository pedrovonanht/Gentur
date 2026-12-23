#!/usr/bin/env bash
# Setup inicial do ambiente de desenvolvimento. Pode ser rodado quantas vezes quiser.
#
#   ./setup.sh
#
# Só precisa de Docker (com o plugin Compose): PHP, Composer, Node e Postgres rodam em container.
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

# Os arquivos gerados nos containers ficam com o seu usuário, não com root.
export HOST_UID="${HOST_UID:-$(id -u)}"
export HOST_GID="${HOST_GID:-$(id -g)}"

COMPOSE=(docker compose -f infra/compose.yaml)
# Mesmos padrões do infra/compose.yaml, para o Laravel e o Postgres combinarem.
DB_DATABASE="${DB_DATABASE:-gentur}"
DB_USERNAME="${DB_USERNAME:-gentur}"
DB_PASSWORD="${DB_PASSWORD:-secret}"
APP_PORT="${APP_PORT:-8080}"

step() { printf '\n==> %s\n' "$1"; }

# Roda um comando no container do app, sem TTY (seguro em script).
in_app() { "${COMPOSE[@]}" run --rm -T app "$@"; }

# Define CHAVE=valor no src/.env: troca a linha (inclusive comentada) ou acrescenta.
set_env() {
  if grep -qE "^#?[[:space:]]*$1=" src/.env; then
    sed -i.bak -E "s|^#?[[:space:]]*$1=.*|$1=$2|" src/.env && rm -f src/.env.bak
  else
    echo "$1=$2" >> src/.env
  fi
}

step "Verificando o Docker"
command -v docker >/dev/null || { echo "Docker não encontrado. Instale em https://docs.docker.com/get-docker/" >&2; exit 1; }
docker compose version >/dev/null 2>&1 || { echo "Plugin 'docker compose' não encontrado." >&2; exit 1; }
docker info >/dev/null 2>&1 || { echo "O Docker está instalado, mas o daemon não responde (está rodando? seu usuário tem permissão?)." >&2; exit 1; }

# Se o Docker criasse src/ ao montar o volume, ela ficaria como root.
mkdir -p src

step "Construindo a imagem do PHP"
"${COMPOSE[@]}" build app

# Só acontece num clone vazio de src/ (o repositório do avaliador já traz o projeto).
if [ ! -f src/artisan ]; then
  step "Criando o projeto Laravel 12 em src/"
  in_app composer create-project "laravel/laravel:^12.0" . --no-interaction
fi

step "Instalando dependências do Composer"
in_app composer install --no-interaction

step "Configurando src/.env"
[ -f src/.env ] || cp src/.env.example src/.env
set_env APP_URL "http://localhost:${APP_PORT}"
set_env DB_CONNECTION pgsql
set_env DB_HOST db
set_env DB_PORT 5432
set_env DB_DATABASE "$DB_DATABASE"
set_env DB_USERNAME "$DB_USERNAME"
set_env DB_PASSWORD "$DB_PASSWORD"
grep -qE '^APP_KEY=.+' src/.env || in_app php artisan key:generate --force

step "Criando as tabelas no Postgres"
in_app php artisan migrate --force
# Para criar o usuário administrador inicial, rode o seeder aqui quando ele existir:
#   in_app php artisan db:seed --force

step "Linkando o storage (fotos de perfil)"
in_app php artisan storage:link --force

step "Subindo os serviços (nginx, php-fpm, postgres, vite)"
"${COMPOSE[@]}" up -d

cat <<EOF

Pronto!
  Sistema:   http://localhost:${APP_PORT}
  Vite:      instala o node_modules na primeira vez; acompanhe com
             docker compose -f infra/compose.yaml logs -f vite

Artisan no container:  ./art migrate:status
Para usar só 'art', adicione ao ~/.bashrc ou ~/.zshrc:
  alias art='$PWD/art'
EOF
