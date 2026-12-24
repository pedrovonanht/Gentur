# Gentur

## Qualidade de código

- PHP: Pint (`./in composer lint`) e Larastan nível 8 (`./in composer stan`; `./stan-changed` analisa só o que mudou).
- JS: ESLint (`npm --prefix src run lint:check`) e Prettier (`npm --prefix src run format:check` / `format:fix`).

## Testes

- Pest 4 (`./in composer test`, ou `./in vendor/bin/pest --filter "texto do teste"`).
- Testes de `tests/Feature` sobem o Laravel e usam `RefreshDatabase`; `tests/Unit` roda sem o framework.
- Nos testes de Feature use os helpers de `Pest\Laravel` (`get()`, `postJson()`, `actingAs()`…) em vez de `$this->get()`: o Larastan não enxerga os métodos do Laravel em `$this` dentro dos closures do Pest.
- Os testes rodam no mesmo Postgres do desenvolvimento (config do `.env`), sem banco separado. O `RefreshDatabase` recria o schema, então **rodar os testes apaga os dados do banco de desenvolvimento**.
