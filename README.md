# Gentur

## Primeiro acesso

O `./setup.sh` cria um administrador inicial (`php artisan db:seed`) com os dados de `ADMIN_NAME`, `ADMIN_EMAIL` e `ADMIN_PASSWORD` do `src/.env` (padrão: `admin@gentur.test` / `senha-provisoria`). Essa senha é provisória: no primeiro login o sistema pede uma nova (mínimo de 8 caracteres, diferente da provisória) antes de liberar qualquer tela. Rodar o seed de novo não duplica o administrador.

## Qualidade de código

- PHP: Pint (`./in composer lint`) e Larastan nível 8 (`./in composer stan`; `./stan-changed` analisa só o que mudou).
- JS: ESLint (`npm --prefix src run lint:check`) e Prettier (`npm --prefix src run format:check` / `format:fix`).

## Audit de dependências

- O workflow `audit.yml` roda a cada PR, a cada push na `main` e toda segunda-feira, e falha só com vulnerabilidade **crítica** (as menores aparecem no log). Localmente: `./in composer audit:critical` (PHP) e `npm --prefix src run audit:critical` (JS).

## Testes

- Pest 4. `./test` roda a suíte inteira, do zero e num só comando (é o mesmo do CI): prepara imagem, vendor, `.env`, Postgres saudável e o banco `gentur_test` (`./setup.sh --minimal`) e só então roda `composer test`. Para focar num teste com o ambiente já pronto: `./in vendor/bin/pest --filter "texto do teste"`.
- Testes de `tests/Feature` sobem o Laravel e usam `RefreshDatabase`; `tests/Unit` roda sem o framework.
- O `@vite` das views é desligado nos testes (`withoutVite()` no `tests/TestCase.php`): o CI não tem `public/build` nem Vite rodando. Para testar nginx/Vite/JS no navegador seria preciso um workflow E2E à parte.
- Nos testes de Feature use os helpers de `Pest\Laravel` (`get()`, `postJson()`, `actingAs()`…) em vez de `$this->get()`: o Larastan não enxerga os métodos do Laravel em `$this` dentro dos closures do Pest.
- Os testes rodam no Postgres do container, mas no banco `gentur_test` (fixado no `phpunit.xml`), então o `RefreshDatabase` nunca encosta no banco de desenvolvimento. O `./setup.sh` (completo ou `--minimal`) cria esse banco se ele não existir.
