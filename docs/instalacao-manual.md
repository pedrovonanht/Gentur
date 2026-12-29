# Instalação manual

Os mesmos passos do [`setup.sh`](../setup.sh), um a um, para quem prefere não rodar um script. No fim, o sistema fica igual.

Os comandos rodam dentro de containers, que só enxergam a pasta do projeto. Nada é instalado direto na sua máquina.

## Antes de começar

Você precisa de **Docker com Compose** e de um terminal Bash (Linux, macOS ou WSL 2). No Windows, clone o projeto numa pasta do Linux do WSL, como `~/`, e não em `/mnt/c`.

## Passo a passo

Rode tudo no mesmo terminal, a partir da raiz do projeto.

**1. Baixe o projeto**

```bash
git clone https://github.com/pedrovonanht/Gentur.git
cd Gentur
```

**2. Informe o seu usuário ao Docker**, para os arquivos criados pelos containers ficarem no seu nome

```bash
export HOST_UID=$(id -u) HOST_GID=$(id -g)
```

**3. Construa a imagem do PHP**, descrita em [`infra/php/Dockerfile`](../infra/php/Dockerfile)

```bash
docker compose -f infra/compose.yaml build app
```

**4. Instale as dependências do PHP.** Este comando também liga o banco de dados

```bash
docker compose -f infra/compose.yaml run --rm app composer install
```

**5. Crie o arquivo de configuração e a chave da aplicação**

```bash
cp src/.env.example src/.env
docker compose -f infra/compose.yaml run --rm app php artisan key:generate
```

**6. Crie as tabelas, o administrador e os dados de exemplo**

```bash
docker compose -f infra/compose.yaml run --rm app php artisan migrate --seed
```

**7. Libere o acesso às fotos dos motoristas**

```bash
docker compose -f infra/compose.yaml run --rm app php artisan storage:link
```

**8. Ligue o sistema.** Na primeira vez demora alguns minutos, porque instala as dependências do JavaScript

```bash
docker compose -f infra/compose.yaml up -d --wait
```

Abra **http://localhost:8080** e entre com `admin@gentur.test` / `senha-provisoria`.

## Usar outra porta

Se a 8080 estiver ocupada, faça isto antes do passo 8, trocando 8081 pela porta que quiser:

```bash
export APP_PORT=8081
```

Em `src/.env`, mude também a linha `APP_URL` para `http://localhost:8081`.

## Rodar os testes de PHP

Com o sistema ligado, crie o banco separado dos testes (só na primeira vez) e rode o Pest:

```bash
docker compose -f infra/compose.yaml exec db createdb -U gentur gentur_test
docker compose -f infra/compose.yaml exec app vendor/bin/pest
```

## Parar e remover

```bash
docker compose -f infra/compose.yaml down      # para e mantém os dados
docker compose -f infra/compose.yaml down -v   # para e apaga também o banco
```

Depois do segundo comando, basta apagar a pasta do projeto e, se quiser, a imagem do PHP: `docker image rm gentur-php`.
