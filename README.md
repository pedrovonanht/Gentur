# Gentur

Sistema web administrativo para gerenciar **viagens de turismo**, com veículos, motoristas, usuários administradores e uma API REST de viagens. Desenvolvido como teste prático, para um processo seletivo.

▶️ **[Assista à apresentação do projeto (15 min)](https://youtu.be/3sBy0V-6aKo)**

<img width="1000" height="494" alt="demo" src="https://github.com/user-attachments/assets/34138517-8ddb-4e43-9ce5-d67fe56a86ea" />

## Como executar

Você só precisa de **Docker com Compose** e de um terminal Bash (Linux, macOS ou WSL 2).

```bash
git clone https://github.com/pedrovonanht/Gentur.git
cd Gentur
./setup.sh
```
>Prefere não rodar um script? A [instalação manual](docs/instalacao-manual.md) traz os mesmos passos, um a um, com a explicação de cada comando.

Abra **http://localhost:8080** e entre com `admin@gentur.test` / `senha-provisoria`. O sistema pede uma nova senha no primeiro acesso e já vem com dados de exemplo.

No Windows, rode tudo dentro do terminal do WSL 2, com o projeto clonado numa pasta do Linux (como `~/`), e não em `/mnt/c`: o Docker lê o disco do Windows muito devagar e a instalação trava. O `./setup.sh` avisa e para se detectar isso.

Para usar outra porta: `APP_PORT=8081 ./setup.sh`. Para parar: `docker compose -f infra/compose.yaml down`.

## Funcionalidades

- **Viagens:** cadastro, edição, exclusão, busca e filtros.
- **Veículos e motoristas:** cadastro completo, com foto e CNH do motorista. Quem tem viagens não pode ser excluído.
- **Usuários administradores:** senha provisória, troca obrigatória no primeiro acesso, bloqueio e exclusão.
- **API REST** para listar as viagens.

**Além do que foi pedido**

- **Status automático:** a viagem passa por Agendada, Em andamento e Concluída conforme o horário, e o administrador pode mudar à mão.
- **Sino de notificações:** avisa sobre viagens nas próximas 24 horas, CNH vencida ou perto de vencer e CNH que vence antes do fim de uma viagem.
- **Estatísticas:** viagens por mês e por status.

## Tecnologias

| Camada | Tecnologia |
| --- | --- |
| Backend | PHP 8.4 e Laravel 12, em modo monolítico |
| Banco de dados | PostgreSQL 17 |
| Frontend | Blade, Tailwind CSS 4, Alpine.js 3 e Vite 7 |
| Infraestrutura | Docker Compose (nginx, php-fpm, Postgres e Node) |
| Testes | Pest 4 (PHP) e Vitest (JavaScript) |
| Qualidade | Pint, Larastan nível 8, ESLint, Prettier e GitHub Actions |

## API

```bash
curl "http://localhost:8080/api/v1/trips?status=completed&search=Gramado"
```

`GET /api/v1/trips` lista as viagens em JSON, com filtros e paginação. É pública por escolha e não expõe dados pessoais do motorista. Parâmetros e exemplo de resposta: [docs/api.md](docs/api.md).

## Arquitetura

```text
rota → middleware → FormRequest → Controller → Service → Model → Blade ou JSON
```

Os controllers são curtos, as regras de negócio ficam nos Services e a validação, nos FormRequests. As senhas são salvas com hash bcrypt.

### Banco de dados

[![Diagrama ER resumido: veículo, viagem, motorista, usuário e aviso lido](docs/er-resumido.png)](docs/banco-de-dados.md)

O diagrama mostra os campos principais. O modelo lógico completo está em [docs/banco-de-dados.md](docs/banco-de-dados.md).

## Testes e qualidade

```bash
./test pest   # testes de PHP, só precisa do Docker
./test        # PHP e JavaScript, precisa do Node 24
```

Em cada pull request, um quality gate no GitHub Actions confere testes, análise estática, estilo e vulnerabilidades nas dependências.

O projeto foi feito em ciclos de TDD com apoio do Claude Code, com [etapas e limites definidos](docs/desenvolvimento.md#fluxo-de-desenvolvimento-com-ia) para a IA.

## Documentação

Os detalhes técnicos ficam em [docs/](docs/README.md):

| Documento | O que explica |
| --- | --- |
| [Instalação manual](docs/instalacao-manual.md) | Como instalar sem o `setup.sh`, comando por comando |
| [Decisões técnicas](docs/decisoes-tecnicas.md) | As escolhas do projeto, os motivos e o que foi descartado |
| [Arquitetura](docs/arquitetura.md) | O caminho de uma requisição e onde fica cada código |
| [Regras de negócio](docs/regras-de-negocio.md) | O que o sistema permite, recusa e calcula |
| [Banco de dados](docs/banco-de-dados.md) | Tabelas, relações e restrições |
| [API](docs/api.md) | Parâmetros, resposta e privacidade |
| [Desenvolvimento](docs/desenvolvimento.md) | Comandos, testes, CI e fluxo com IA |
