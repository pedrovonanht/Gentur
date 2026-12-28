# API REST

A API tem um endpoint, que só lê dados e não exige login:

```text
GET /api/v1/trips
```

Ele devolve as viagens em JSON, 15 por página, da saída mais recente para a mais antiga.

## Parâmetros

Todos são opcionais e podem ser combinados. Um valor inválido é ignorado, como se o filtro não existisse.

| Parâmetro | Valores |
| --- | --- |
| `search` | Texto procurado no nome da viagem, na origem, no destino e no nome do motorista |
| `status` | `scheduled`, `in_progress`, `completed` ou `cancelled` |
| `vehicle_type` | `bus`, `minibus` ou `van` |
| `departure_from` | Saída a partir deste dia (`AAAA-MM-DD`), no horário de São Paulo |
| `departure_until` | Saída até este dia, inclusive |
| `page` | Número da página |

## Exemplo

```bash
curl "http://localhost:8080/api/v1/trips?search=Gramado&status=scheduled"
```

```json
{
  "data": [
    {
      "id": 2,
      "name": "Excursão Serra Gaúcha",
      "origin": "Pelotas",
      "destination": "Gramado",
      "departure_at": "2026-12-28T02:05:00-03:00",
      "arrival_at": "2026-12-28T08:05:00-03:00",
      "status": { "value": "scheduled", "label": "Agendada" },
      "category": { "value": "tourism", "label": "Turismo" },
      "ticket_price": "160.00",
      "vehicle": {
        "id": 5,
        "prefix": "125",
        "name": "Micro Executivo Campanha",
        "type": { "value": "minibus", "label": "Micro-ônibus" }
      },
      "driver": { "id": 2, "name": "Marcos Antônio Pereira" }
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 1 }
}
```

Em `links` e `meta`, o exemplo mostra só os campos principais.

- As datas vêm no horário de São Paulo, com o deslocamento (`-03:00`).
- `status` já é o status calculado, igual ao da tela.
- `ticket_price` é texto, para não perder os centavos, e pode ser `null`.
- Os links de página mantêm os filtros.

## Privacidade

O JSON é montado campo a campo em `src/app/Http/Resources/Trips/TripResource.php`. Do motorista saem só `id` e `name`, nunca CPF, e-mail, telefone ou CNH. O motivo de a rota ser pública está em [decisoes-tecnicas.md](decisoes-tecnicas.md#api-pública-sem-dados-sensíveis).

A tela de viagens e a API usam o mesmo `TripFiltersRequest` e o mesmo `TripService::list()`, então os filtros funcionam igual nas duas.
