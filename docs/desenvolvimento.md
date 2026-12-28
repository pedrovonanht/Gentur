# Desenvolvimento

## Ambiente

O `./setup.sh` prepara e sobe tudo, e pode ser rodado de novo sem estragar nada. Os serviços principais ficam em `infra/compose.yaml`:

| Serviço | Papel | Endereço local |
| --- | --- | --- |
| `nginx` | Recebe as requisições | `localhost:8080` (mude com `APP_PORT`) |
| `app` | PHP 8.4 (php-fpm) | Só na rede do Docker |
| `db` | PostgreSQL 17 | `localhost:5433` (mude com `DB_FORWARD_PORT`) |
| `vite` | CSS e JavaScript, com atualização automática | `localhost:5173` |

O PHP roda só no container, pelo atalho `./in`. Os comandos de JavaScript e o `./commit` rodam na máquina e pedem Node 24.

## Comandos

| O que | Comando |
| --- | --- |
| Rodar algo no container | `./in <comando>` (ex.: `./in artisan migrate:status`) |
| Todos os testes | `./test` |
| Só PHP / só JavaScript | `./test pest` / `./test js` |
| Um teste específico | `./in vendor/bin/pest --filter "texto do teste"` |
| Estilo do PHP (Pint) | `./in composer lint` / `./in composer lint:fix` |
| Análise estática do PHP (Larastan) | `./in composer stan`, ou `./stan-changed` só nos arquivos alterados |
| ESLint | `npm --prefix src run lint:check` / `lint:fix` |
| Prettier | `npm --prefix src run format:check` / `format:fix` |
| Vulnerabilidades críticas | `./in composer audit:critical` / `npm --prefix src run audit:critical` |
| Commit guiado | `./commit` |

## Testes

- **Pest** (`src/tests/Feature/`): testes de integração que passam por rota, validação, regra e banco. Usam um Postgres real, no banco separado `gentur_test`, e nunca tocam nos dados de desenvolvimento.
- **Vitest** (`src/tests/js/unit/`): lógica dos componentes Alpine.

## CI

Três workflows do GitHub Actions rodam em cada pull request e em cada push na `main`, com os mesmos comandos da tabela acima.

| Workflow | O que confere |
| --- | --- |
| `lint` | Pint, Larastan nível 8, ESLint e Prettier |
| `tests` | Pest e Vitest |
| `audit` | Vulnerabilidades críticas nas dependências. Roda também toda segunda-feira |

## Commits

Seguem o [Conventional Commits](https://www.conventionalcommits.org/pt-br/), com a descrição em inglês: `feat(trips): add the trips list page`. Um hook (husky e commitlint) recusa mensagens fora do padrão.

## Fluxo com o Claude Code

O trabalho foi dividido em etapas, cada uma com uma skill em [`.claude/skills/`](../.claude/skills/):

| Etapa | O que faz |
| --- | --- |
| `tdd-red` | Escreve os testes, que falham |
| `tdd-green` | Implementa o backend até os testes passarem |
| `tdd-front` | Cria a tela a partir do Figma |
| `tdd-refactor` | Melhora a leitura do código, sem mudar o comportamento |

As regras que valem para todas estão no [CLAUDE.md](../CLAUDE.md).
