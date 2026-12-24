# Gentur

## Qualidade de código

- PHP: Pint (`./in composer lint`) e Larastan nível 8 (`./in composer stan`; `./stan-changed` analisa só o que mudou).
- JS: ESLint (`npm --prefix src run lint:check`) e Prettier (`npm --prefix src run format:check` / `format:fix`).
