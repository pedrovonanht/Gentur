# Arquitetura

O Gentur é um monolito Laravel. O servidor monta as telas com Blade, e o JavaScript se resume a pequenos componentes Alpine.

```text
rota → middleware → FormRequest → Controller → Service → Model → Blade ou JSON
```

## Onde fica cada coisa

Os caminhos partem de `src/`.

| Camada | Responsabilidade | Onde |
| --- | --- | --- |
| Rotas | Telas em `web.php`, API em `api.php` (prefixo `/api/v1`) | `routes/` |
| Middlewares | Bloqueio de usuário e troca de senha no primeiro acesso | `app/Http/Middleware/` |
| FormRequests | Normalizam e validam a entrada, com mensagens em português | `app/Http/Requests/` |
| Controllers | Chamam o service e escolhem a resposta | `app/Http/Controllers/` |
| Services | Regras de negócio e consultas | `app/Services/` |
| Models | Relações, conversões de tipo e status calculados | `app/Models/` |
| Enums | Valores fixos (status, tipos, categorias) e seus rótulos em português | `app/Enums/` |
| Resources | Formato do JSON da API e dos registros enviados aos painéis | `app/Http/Resources/` |
| Views | Páginas e componentes Blade | `resources/views/` |
| JavaScript | Componentes Alpine | `resources/js/` |

## Exemplo: criar uma viagem

1. `POST /trips` passa pelos middlewares `auth`, `not.blocked` e `password.changed`.
2. `TripRequest` valida os campos e junta data e horário, digitados no horário de São Paulo, em instantes UTC.
3. `TripController::store` entrega os dados a `TripService::create`.
4. O service confere a CNH do motorista e a agenda, salva ou não, e devolve um caso da enum `SaveTripResult`.
5. O controller traduz esse resultado com `match`: volta para a lista com um aviso, ou ao formulário com o erro no campo certo.

Depois de todo formulário, o servidor responde com um redirecionamento (padrão PRG, _Post/Redirect/Get_). Assim, atualizar a página não reenvia os dados.

## Padrões do projeto

### Resultado em enum

Quando uma operação pode ser recusada por uma regra, o service devolve uma enum (`SaveTripResult`, `DeleteDriverResult`, `LoginResult`) em vez de lançar exceção. O service não conhece mensagens nem telas, e a análise estática avisa se um `match` esquecer um caso.

### Middlewares com apelido

Os middlewares próprios são registrados em `bootstrap/app.php`, e as rotas usam só o apelido.

| Apelido | O que faz |
| --- | --- |
| `not.blocked` | Encerra a sessão de quem foi bloqueado enquanto estava logado |
| `password.changed` | Leva quem usa senha provisória para `/first-access` |
| `password.temporary` | Deixa `/first-access` só para quem ainda usa senha provisória |

### Telas com painel lateral

Usuários, veículos e motoristas são cadastrados e editados em um painel ao lado da lista. `CrudPanelState` (PHP) monta o estado inicial, e `crud-page.js` (Alpine) o controla. Se a validação falha, o painel reabre no mesmo modo, com o que a pessoa digitou. O formulário de viagem tem página própria.

### Sino em todas as telas

`NotificationBellComposer`, registrado em `AppServiceProvider`, entrega os avisos ao layout administrativo. Nenhum controller precisa se preocupar com o sino.

### Fuso horário

A aplicação roda em UTC (`app.timezone`). A conversão para São Paulo usa `app.local_timezone` e os métodos `localDepartureAt()` e `localArrivalAt()` de `Trip`.

### Responsividade

No celular, o menu vira uma gaveta e as linhas das listas de viagens e veículos deslizam para mostrar as ações (`swipe-row.js`).

## Rotas

| Rota | Tela ou ação |
| --- | --- |
| `/login`, `/logout`, `/first-access` | Autenticação e primeiro acesso |
| `/` | Redireciona para `/drivers` |
| `/trips` | Viagens |
| `/vehicles` | Veículos |
| `/drivers` | Motoristas. `/drivers?driver={id}` abre a edição daquele motorista |
| `/users` | Administradores |
| `/statistics` | Estatísticas do ano (`?year=2026`) |
| `/notifications/read` | Marca os avisos do sino como vistos |
| `/api/v1/trips` | [API pública](api.md) |

Para ver todas, com métodos e controllers: `./in artisan route:list`.
