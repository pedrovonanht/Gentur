# Desenvolvimento

## Ambiente

O `./setup.sh` prepara e sobe tudo, e pode ser rodado de novo sem estragar nada. Os serviços principais ficam em `infra/compose.yaml`:

| Serviço | Papel | Endereço local |
| --- | --- | --- |
| `nginx` | Recebe as requisições | `localhost:8080` (mude com `APP_PORT`) |
| `app` | PHP 8.4 (php-fpm) | Só na rede do Docker |
| `db` | PostgreSQL 17 | `localhost:5433` (mude com `DB_FORWARD_PORT`) |
| `vite` | CSS e JavaScript, com atualização automática | `localhost:5173` |

No Windows, o projeto deve ficar no Linux do WSL 2 (como `~/`), não em `/mnt/c`: o Docker lê o disco do Windows tão devagar que o Composer estoura o tempo limite. O `./setup.sh` para com uma orientação se detectar isso; `GENTUR_ALLOW_MNT=1 ./setup.sh` ignora a checagem. O `.gitattributes` da raiz força fim de linha LF, porque o Bash não roda scripts com CRLF.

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

## CI: o quality gate

Três workflows do GitHub Actions rodam em cada pull request e em cada push na `main`, com os mesmos comandos da tabela acima.

| Workflow | O que confere |
| --- | --- |
| `lint` | Pint, Larastan nível 8, ESLint e Prettier |
| `tests` | Pest e Vitest |
| `audit` | Vulnerabilidades críticas nas dependências. Roda também toda segunda-feira |

## Commits

Seguem o [Conventional Commits](https://www.conventionalcommits.org/pt-br/), com a descrição em inglês: `feat(trips): add the trips list page`. Um hook (husky e commitlint) recusa mensagens fora do padrão.

## Fluxo de desenvolvimento com IA

As funcionalidades são feitas em ciclos de TDD com o Claude Code. O plano é revisado antes de o código ser escrito, e cada etapa tem uma skill em [`.claude/skills/`](../.claude/skills/):

| Etapa | O que a IA faz | Foco da revisão |
| --- | --- | --- |
| 1. `tdd-red` | Escreve os testes, que falham | As regras de negócio |
| 2. `tdd-green` | Implementa o backend até os testes passarem, sem mexer na tela | A lógica |
| 3. `tdd-front` | Cria a tela a partir do Figma, sem mexer no backend | A fidelidade ao design |
| 4. `tdd-refactor` | Melhora o código, sem mudar o comportamento | A legibilidade |

**Por que em etapas:** a primeira tentativa, de gerar uma funcionalidade inteira de uma vez, deu um código sem padrão e difícil de revisar. Com tarefas menores, a qualidade subiu, e cada revisão passou a ter um só assunto.

**Por que a refatoração é fixa:** a tela de veículos passava nos testes e seguia o design, mas o código estava confuso. A refatoração transformou os elementos repetidos em componentes e virou parte do fluxo.

As regras que valem para todas as etapas estão no [CLAUDE.md](../CLAUDE.md).
