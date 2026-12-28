# Banco de dados

PostgreSQL 17. O esquema é definido pelas migrations em `src/database/migrations/`.

![Diagrama ER resumido: veículo, viagem, motorista, usuário e aviso lido](er-resumido.png)

O diagrama acima mostra só os campos principais. O modelo lógico tem todas as colunas e os tipos (`NN` = obrigatória):

![Modelo lógico completo com as tabelas users, vehicles, drivers, trips e notification_reads](logico-completo.png)

A fonte do diagrama é o [logico-completo.dbml](logico-completo.dbml), que traz também os índices e observações sobre as colunas. Para editá-lo, use o [dbdiagram.io](https://dbdiagram.io).

## Tabelas

| Tabela | O que guarda |
| --- | --- |
| `users` | Administradores do sistema |
| `vehicles` | Veículos da frota |
| `drivers` | Motoristas, com endereço e CNH |
| `trips` | Viagens, cada uma com um veículo e um motorista |
| `notification_reads` | Quais avisos do sino cada usuário já viu |

As tabelas internas do Laravel (sessões, cache, filas) ficaram fora dos diagramas.

## Relações

- `trips.vehicle_id` e `trips.driver_id` usam `restrict`: o banco recusa excluir um veículo ou motorista com viagens. O service confere antes, para mostrar uma mensagem amigável.
- `notification_reads.user_id` usa `cascade`. Como a exclusão de usuário é lógica, ele só age se a linha for apagada de fato.

## Colunas que merecem atenção

| Coluna | Detalhe |
| --- | --- |
| `trips.status` | `null` = automático. Só guarda o status escolhido à mão |
| `trips.departure_at`, `trips.arrival_at` | `timestamptz`, gravadas em UTC |
| `users.email` | Único só entre usuários não excluídos, com um índice parcial (`WHERE deleted_at IS NULL`) |
| `users.must_change_password` | `true` enquanto a senha é provisória |
| `users.blocked_at` | Preenchida = usuário bloqueado |
| `vehicles.chassis` | A marca do chassi (ex.: Scania), não o número |
| `vehicles.amenities` | Lista de comodidades em `jsonb` |
| `drivers.photo_path` | Caminho da foto no disco público, em `storage/app/public` |

Status, tipos e categorias são gravados como texto em inglês e convertidos para enums em `src/app/Enums/`.

## Dados iniciais

O `./setup.sh` roda os seeders:

- `AdminUserSeeder` cria o primeiro administrador, com os valores `ADMIN_NAME`, `ADMIN_EMAIL` e `ADMIN_PASSWORD` do `src/.env`.
- `DemoDataSeeder` cria os dados de exemplo: 30 viagens, 6 veículos, 8 motoristas e 2 administradores. Só roda se o banco ainda não tiver veículos, motoristas nem viagens.

Rodar os seeders de novo não duplica nada.
