commite em conventional commits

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
