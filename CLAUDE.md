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

### Larastan

1. **Não use `@phpstan-ignore` (nem `ignoreErrors` no `phpstan.neon` nem baseline) para silenciar um aviso.** Corrija o tipo ou a lógica (PHPDoc/generics, type hint, cast, checagem de `null`). Só ignore quando for um falso positivo comprovado, com comentário explicando o porquê, e avise o usuário.
2. **Durante o desenvolvimento, analise apenas os arquivos alterados** com `./stan-changed`. Deixe `./in composer stan` (análise completa) para o fim da tarefa e para o CI.

### ESLint

Config em `src/eslint.config.js` (flat config, `eslint-config-prettier` por último). Corrija o código em vez de usar `eslint-disable`.

## Testes

| O quê | Comando |
| --- | --- |
| Suíte completa, do zero (a mesma do CI) | `./test` |
| Um teste só (ambiente já preparado) | `./in vendor/bin/pest --filter "texto do teste"` |

`./test` prepara tudo (imagem, vendor, `.env`, Postgres saudável, banco `gentur_test`) e roda o Pest. Rode-o antes de dar a tarefa por terminada.

### Estilo dos testes

1. Em erro de validação, confira a **mensagem em português**, não só o campo: `assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.'])`, como em `tests/Feature/Auth/LoginTest.php`.
2. Testes legíveis: `describe`/`it` com nomes em inglês, helpers em `tests/Pest.php` e poucos comentários. Cubra os casos que garantem o comportamento, sem exaustão.

## CI

`.github/workflows/lint.yml` e `tests.yml` rodam os mesmos comandos das tabelas acima. Não ponha lógica de preparo de ambiente no YAML: ela fica nos scripts (`setup.sh`, `test`), para local e CI nunca divergirem.
