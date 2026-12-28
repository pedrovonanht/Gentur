# Gentur

Sistema web administrativo para gerenciar **viagens de turismo**, com veículos, motoristas, usuários administradores e uma API REST de viagens. Desenvolvido como teste prático, para um processo seletivo.

<img width="1000" height="494" alt="demo" src="https://github.com/user-attachments/assets/34138517-8ddb-4e43-9ce5-d67fe56a86ea" />

## Como executar

Você só precisa de **Docker com Compose** e de um terminal Bash (Linux, macOS ou WSL 2).

```bash
git clone https://github.com/pedrovonanht/Gentur.git
cd Gentur
./setup.sh
```

Abra **http://localhost:8080** e entre com `admin@gentur.test` / `senha-provisoria`. O sistema pede uma nova senha no primeiro acesso.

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

`GET /api/v1/trips` devolve 15 viagens por página (`page`). Filtros opcionais: `search`, `status`, `vehicle_type`, `departure_from` e `departure_until`.

A rota é pública por escolha e não expõe dados pessoais como CPF, e-mail ou CNH: do motorista, saem só `id` e `name`.

## Arquitetura e decisões

```text
rota → middleware → FormRequest → Controller → Service → Model → Blade ou JSON
```

- **Controllers magros:** as regras de negócio ficam nos Services, e a validação, nos FormRequests.
- **Integridade no banco:** a chave estrangeira impede excluir veículo ou motorista com viagens.
- **Datas em UTC** no banco, exibidas no horário de São Paulo.
- **Senhas** salvas com hash bcrypt.

![Diagrama ER resumido](docs/er-resumido.png)

A pasta [docs/](docs/README.md) traz os detalhes: arquitetura, regras de negócio, banco de dados, API, desenvolvimento e decisões. Ela também serve de contexto para uma LLM que vá ler o projeto.

## Testes e qualidade

```bash
./test pest   # testes de PHP, só precisa do Docker
./test        # PHP e JavaScript, precisa do Node 24
```

O GitHub Actions roda testes, análise estática, padrão de código e auditoria de dependências.

O projeto foi feito em ciclos de TDD com apoio do Claude Code. As regras de trabalho estão no [CLAUDE.md](CLAUDE.md) e em [.claude/skills/](.claude/skills/).
