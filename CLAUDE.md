# Sobre commits
commite em conventional commits, não commite sem antes exibir as propostas de commits e pedir a aprovação.

## Middlewares

Todo middleware próprio ganha um apelido registrado explicitamente em `src/bootstrap/app.php` (`$middleware->alias([...])`), e as rotas usam só o apelido. Assim, quem lê o código acha num único lugar todos os middlewares que existem.

## Lint e análise estática

PHP roda só no container (use `./in`); Node roda no host, dentro de `src/`.

| O quê | Comando |
| --- | --- |
| Estilo PHP (Pint) | `./in composer lint` / `./in composer lint:fix` |
| Análise PHP (Larastan, nível 8) | `./in composer stan` (completa) |
| Análise PHP só dos arquivos alterados | `./stan-changed` |
| JS (ESLint) | `npm --prefix src run lint:check` / `lint:fix` |
| Formatação JS (Prettier) | `npm --prefix src run format:check` / `format:fix` |

### Audit de dependências

Falha só com vulnerabilidade **crítica**; as de severidade menor aparecem no log, mas não barram o merge.

| O quê | Comando |
| --- | --- |
| Composer | `./in composer audit:critical` |
| npm | `npm --prefix src run audit:critical` |

### Larastan

1. **Não use `@phpstan-ignore` (nem `ignoreErrors` no `phpstan.neon` nem baseline) para silenciar um aviso.** Corrija o tipo ou a lógica (PHPDoc/generics, type hint, cast, checagem de `null`). Só ignore quando for um falso positivo comprovado, com comentário explicando o porquê, e avise o usuário.
2. **Durante o desenvolvimento, analise apenas os arquivos alterados** com `./stan-changed`. Deixe `./in composer stan` (análise completa) para o fim da tarefa e para o CI.

### ESLint

Config em `src/eslint.config.js` (flat config, `eslint-config-prettier` por último). Corrija o código em vez de usar `eslint-disable`.

## Testes

| O quê | Comando |
| --- | --- |
| Suíte completa, do zero (Vitest e Pest) | `./test` |
| Só o Vitest (JS, no host, sem Docker) | `./test js` |
| Só o Pest (PHP, no container) | `./test pest` |
| Um teste só (ambiente já preparado) | `./in vendor/bin/pest --filter "texto do teste"` |

`./test` prepara tudo (imagem, vendor, `.env`, Postgres saudável, banco `gentur_test`) e roda o Vitest e o Pest. Rode-o antes de dar a tarefa por terminada. No CI, cada job roda a sua parte (`./test js` e `./test pest`).

Os testes de JS ficam em `src/tests/js/unit/` e cobrem a lógica dos componentes Alpine de `src/resources/js/` (`*.test.js`, com `import` explícito de `vitest`).

### Estilo dos testes

1. Em erro de validação, confira a **mensagem em português**, não só o campo: `assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.'])`, como em `tests/Feature/Auth/LoginTest.php`.
2. Testes legíveis: `describe`/`it` com nomes em inglês, helpers em `tests/Pest.php` e poucos comentários. Cubra os casos que garantem o comportamento, sem exaustão.

## CI

`.github/workflows/lint.yml`, `tests.yml` e `audit.yml` rodam os mesmos comandos das tabelas acima. Não ponha lógica de preparo de ambiente no YAML: ela fica nos scripts (`setup.sh`, `test`), para local e CI nunca divergirem.

# Contexto do projeto

@context.md

# Dúvidas

Se algum ponto estiver nebuloso, pergunte. Estou aqui para direcionar.

- Pergunte antes de implementar quando houver mais de uma interpretação possível ou faltar uma decisão minha. Não escolha por conta própria em silêncio.
- Junte as dúvidas em uma só mensagem, com as opções e a que você recomenda.
- Não pergunte o que dá para descobrir lendo o código, os testes ou o contexto do projeto.

# Legibilidade do código

Sou leigo em PHP e Laravel e vou precisar explicar este código a outras pessoas. Entre uma versão curta e uma versão clara, escolha a clara, mesmo que tenha mais linhas.

- Escreva código semântico, com nomes que descrevem a intenção, no idioma já usado no projeto.
- Evite atalhos que só poupam linhas, como ternários aninhados e encadeamentos longos de métodos.
- Guarde valores intermediários em variáveis com nomes descritivos.
- Entre dois recursos do Laravel que fazem o mesmo, use o mais explícito.
- Use poucos comentários, sempre sucintos, e só onde o motivo não fica claro pelo código.

# Regras gerais

- Siga a organização do código que já existe.
- Não altere, pule nem apague testes existentes. Se achar um erro neles ou precisar de uma mudança, pare e me pergunte antes.
- Pergunte antes de instalar um pacote novo.