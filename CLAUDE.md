# Gentur

Sistema administrativo de viagens de turismo em Laravel 12 monolítico (Blade, Tailwind, Alpine.js e Postgres), com uma API REST pública de viagens. O código da aplicação fica em `src/` e o ambiente Docker, em `infra/`. Instruções de execução: [README.md](README.md). Arquitetura, regras de negócio e decisões: [docs/](docs/README.md). Ao mudar um comportamento descrito lá, atualize o arquivo correspondente.

## Como trabalhar

### Dúvidas

Se algum ponto estiver nebuloso, pergunte. Estou aqui para direcionar.

- Pergunte antes de implementar quando houver mais de uma interpretação possível ou faltar uma decisão minha. Não escolha por conta própria em silêncio.
- Junte as dúvidas em uma só mensagem, com as opções e a que você recomenda.
- Não pergunte o que dá para descobrir lendo o código, os testes ou a documentação.

### Regras gerais

- Siga a organização do código que já existe.
- Não altere, pule nem apague testes existentes. Se achar um erro neles ou precisar de uma mudança, pare e me pergunte antes.
- Pergunte antes de instalar um pacote novo.

### Commits

Use Conventional Commits, com a descrição em inglês. Antes de commitar, mostre as propostas de commit e espere a aprovação.

## Convenções de código

### Legibilidade

Estou aprendendo PHP e Laravel e vou explicar este código a outras pessoas. Entre uma versão curta e uma versão clara, escolha a clara, mesmo que tenha mais linhas.

- Escreva código semântico, com nomes que descrevem a intenção, no idioma já usado no projeto.
- Evite atalhos que só poupam linhas, como ternários aninhados e encadeamentos longos de métodos.
- Guarde valores intermediários em variáveis com nomes descritivos.
- Entre dois recursos do Laravel que fazem o mesmo, use o mais explícito.
- Use poucos comentários, sempre sucintos, e só onde o motivo não fica claro pelo código.

### Middlewares

Todo middleware próprio ganha um apelido registrado explicitamente em `src/bootstrap/app.php` (`$middleware->alias([...])`), e as rotas usam só o apelido. Assim, quem lê o código acha num único lugar todos os middlewares que existem.

## Testes

| O quê | Comando |
| --- | --- |
| Suíte completa, do zero (Vitest e Pest) | `./test` |
| Só o Vitest (JS, no host, sem Docker) | `./test js` |
| Só o Pest (PHP, no container) | `./test pest` |
| Um teste só (ambiente já preparado) | `./in vendor/bin/pest --filter "texto do teste"` |

O `./test` prepara tudo (imagem, vendor, `.env`, Postgres saudável e o banco `gentur_test`) e roda o Vitest e o Pest. Rode-o antes de dar a tarefa por terminada.

### Ambiente dos testes

- `tests/Feature` sobe o Laravel e usa `RefreshDatabase`; `tests/Unit` roda sem o framework.
- O Pest usa o banco `gentur_test` (fixado no `phpunit.xml`), então nunca encosta no banco de desenvolvimento.
- O `@vite` das views é desligado nos testes (`withoutVite()` em `tests/TestCase.php`), porque o CI não tem `public/build` nem Vite rodando.
- Os testes de JS ficam em `src/tests/js/unit/` e cobrem a lógica dos componentes Alpine de `src/resources/js/` (`*.test.js`, com `import` explícito de `vitest`).

### Estilo dos testes

- Em erro de validação, confira a **mensagem em português**, não só o campo: `assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.'])`, como em `tests/Feature/Auth/LoginTest.php`.
- Use `describe`/`it` com nomes em inglês, helpers em `tests/Pest.php` e poucos comentários. Cubra os casos que garantem o comportamento, sem exaustão.
- Nos testes de Feature, use os helpers de `Pest\Laravel` (`get()`, `postJson()`, `actingAs()`) em vez de `$this->get()`: o Larastan não enxerga os métodos do Laravel em `$this` dentro dos closures do Pest.

## Lint e análise estática

PHP roda só no container (use `./in`); Node roda no host, dentro de `src/`.

| O quê | Comando |
| --- | --- |
| Estilo PHP (Pint) | `./in composer lint` / `./in composer lint:fix` |
| Análise PHP completa (Larastan, nível 8) | `./in composer stan` |
| Análise PHP só dos arquivos alterados | `./stan-changed` |
| JS (ESLint) | `npm --prefix src run lint:check` / `lint:fix` |
| Formatação JS (Prettier) | `npm --prefix src run format:check` / `format:fix` |

### Larastan

- **Não silencie avisos** com `@phpstan-ignore`, `ignoreErrors` no `phpstan.neon` ou baseline. Corrija o tipo ou a lógica (PHPDoc/generics, type hint, cast, checagem de `null`). Só ignore um falso positivo comprovado, com comentário explicando o porquê, e me avise.
- **Durante o desenvolvimento**, analise só os arquivos alterados com `./stan-changed`. Deixe a análise completa para o fim da tarefa e para o CI.

### ESLint

A configuração fica em `src/eslint.config.js` (flat config, com `eslint-config-prettier` por último). Corrija o código em vez de usar `eslint-disable`.

## Auditoria de dependências

Falha só com vulnerabilidade **crítica**; as de severidade menor aparecem no log, mas não barram o merge.

| O quê | Comando |
| --- | --- |
| Composer | `./in composer audit:critical` |
| npm | `npm --prefix src run audit:critical` |

## CI

Os workflows `lint.yml`, `tests.yml` e `audit.yml`, em `.github/workflows/`, rodam os mesmos comandos das tabelas acima. Não ponha lógica de preparo de ambiente no YAML: ela fica nos scripts (`setup.sh` e `test`), para o ambiente local e o CI nunca divergirem.
