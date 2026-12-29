# Documentação técnica do Gentur

O [README principal](../README.md) mostra o que o sistema faz e como rodar. Esta pasta explica como ele funciona por dentro, para quem vai ler ou alterar o código.

| Arquivo | Responde a |
| --- | --- |
| [instalacao-manual.md](instalacao-manual.md) | Como instalar sem rodar o `setup.sh`? |
| [arquitetura.md](arquitetura.md) | Por onde passa uma requisição? Onde fica cada tipo de código? |
| [regras-de-negocio.md](regras-de-negocio.md) | O que o sistema permite, recusa e calcula? |
| [banco-de-dados.md](banco-de-dados.md) | Quais são as tabelas, as relações e as restrições? |
| [api.md](api.md) | Como usar `GET /api/v1/trips`? |
| [desenvolvimento.md](desenvolvimento.md) | Como preparar o ambiente, testar e passar no CI? |
| [decisoes-tecnicas.md](decisoes-tecnicas.md) | Por que foi feito assim, e o que foi descartado? |

## Resumo

- Monolito Laravel 12 (PHP 8.4) com Blade, Tailwind CSS 4, Alpine.js 3 e PostgreSQL 17.
- A aplicação fica em `src/` e o Docker, em `infra/`. O PHP só existe no container: use `./in <comando>`.
- Caminho de uma requisição: rota → middleware → FormRequest → Controller → Service → Model → Blade ou JSON.
- As regras de negócio ficam em `src/app/Services/`, e a validação de entrada, em `src/app/Http/Requests/`.
- O código é em inglês. As telas, as mensagens e os comentários são em português.
- O banco guarda as datas das viagens em UTC. As telas e a API usam o horário de São Paulo.
- `trips.status` vazio (`null`) significa status automático. Para saber o status de uma viagem, use `Trip::status()`, nunca a coluna.
- Há um só nível de acesso: todo administrador vê todas as telas. Só a API de viagens é pública.
- As regras para quem altera o código estão no [CLAUDE.md](../CLAUDE.md).

Lembrando que, se esta documentação e o código discordarem, vale o código. Os testes em `src/tests/Feature/` descrevem o comportamento esperado.
