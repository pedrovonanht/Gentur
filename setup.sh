#!/usr/bin/env bash
# Setup inicial do ambiente (idempotente). Requer apenas Docker com Compose.
#   ./setup.sh            ambiente de desenvolvimento completo (migra o banco e sobe nginx/vite)
#   ./setup.sh --minimal  só o que lint e testes precisam: imagem, vendor, .env, Postgres saudável
#                         e o banco gentur_test. É o que o ./test e o CI usam.
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

MINIMAL=0
for arg in "$@"; do
  case "$arg" in
    --minimal) MINIMAL=1 ;;
    -h|--help) sed -n '2,5p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'; exit 0 ;;
    *) echo "Opção desconhecida: $arg (use --minimal ou --help)" >&2; exit 1 ;;
  esac
done

export HOST_UID="${HOST_UID:-$(id -u)}"
export HOST_GID="${HOST_GID:-$(id -g)}"

COMPOSE=(docker compose -f infra/compose.yaml)
DB_DATABASE="${DB_DATABASE:-gentur}"
DB_USERNAME="${DB_USERNAME:-gentur}"
DB_PASSWORD="${DB_PASSWORD:-secret}"
APP_PORT="${APP_PORT:-8080}"

step() { printf '\n==> %s\n' "$1"; }

in_app() { "${COMPOSE[@]}" run --rm -T app "$@"; }

# Troca a linha CHAVE=... (mesmo comentada) ou acrescenta no fim.
set_env() {
  if grep -qE "^#?[[:space:]]*$1=" src/.env; then
    sed -i.bak -E "s|^#?[[:space:]]*$1=.*|$1=$2|" src/.env && rm -f src/.env.bak
  else
    echo "$1=$2" >> src/.env
  fi
}

# No WSL, /mnt/c (e as outras letras) é o disco do Windows. O Docker lê essa pasta tão devagar
# que o Composer estoura o tempo limite e o sistema fica lento.
project_is_on_windows_disk() {
  [[ "$(pwd -P)" == /mnt/[a-z]/* ]]
}

step "Verificando a pasta do projeto"
if project_is_on_windows_disk && [ "${GENTUR_ALLOW_MNT:-0}" != 1 ]; then
  cat >&2 <<EOF
O projeto está numa pasta do Windows ($(pwd -P)).
O Docker lê essa pasta muito devagar: a instalação trava e o sistema fica lento.

Clone o projeto dentro do Linux do WSL e rode o setup de lá:
  cd ~
  git clone https://github.com/pedrovonanht/Gentur.git
  cd Gentur
  ./setup.sh

Para continuar aqui mesmo assim: GENTUR_ALLOW_MNT=1 ./setup.sh
EOF
  exit 1
fi

step "Verificando o Docker"
command -v docker >/dev/null || { echo "Docker não encontrado. Instale em https://docs.docker.com/get-docker/" >&2; exit 1; }
docker compose version >/dev/null 2>&1 || { echo "Plugin 'docker compose' não encontrado." >&2; exit 1; }
docker info >/dev/null 2>&1 || { echo "O daemon do Docker não responde (está rodando? seu usuário tem permissão?)." >&2; exit 1; }

# Criada aqui para não nascer como root quando o Docker monta o volume.
mkdir -p src

step "Construindo a imagem do PHP"
"${COMPOSE[@]}" build app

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

step "Subindo o Postgres e esperando ficar saudável"
# --wait bloqueia até o healthcheck passar (ou falha em --wait-timeout), então nada abaixo corre
# contra um banco ainda iniciando.
"${COMPOSE[@]}" up -d --wait --wait-timeout 90 db

if [ "$MINIMAL" -eq 0 ]; then
  step "Criando as tabelas no Postgres"
  in_app php artisan migrate --force
  step "Criando o administrador inicial e os dados de exemplo"
  in_app php artisan db:seed --force
fi

step "Criando o banco de testes (gentur_test)"
# Os testes usam um banco próprio (ver phpunit.xml), para o RefreshDatabase nunca apagar o de desenvolvimento.
"${COMPOSE[@]}" exec -T db sh -c '
  psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -tAc "SELECT 1 FROM pg_database WHERE datname = '"'"'gentur_test'"'"'" | grep -q 1 \
    || createdb -U "$POSTGRES_USER" gentur_test'

if [ "$MINIMAL" -eq 1 ]; then
  printf '\nAmbiente mínimo pronto (Postgres + gentur_test). Rode ./test ou ./in composer lint.\n'
  exit 0
fi

step "Linkando o storage (fotos de perfil)"
in_app php artisan storage:link --force

step "Subindo os serviços e esperando o Vite (na primeira vez ele instala o node_modules)"
# --wait bloqueia até o healthcheck do Vite passar; sem isso a primeira página dá erro 500.
if ! "${COMPOSE[@]}" up -d --wait --wait-timeout 300; then
  echo "O Vite não ficou pronto a tempo. Veja o log: docker compose -f infra/compose.yaml logs vite" >&2
  exit 1
fi

cat <<EOF

Pronto!
  Sistema:   http://localhost:${APP_PORT}
  Vite:      http://localhost:5173 (hot reload)

Comandos no container: ./in artisan migrate:status | ./in composer lint
Para usar só 'in', adicione ao ~/.bashrc ou ~/.zshrc:
  alias in='$PWD/in'
EOF
