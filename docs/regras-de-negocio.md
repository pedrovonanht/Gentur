# Regras de negócio

Cada seção indica o arquivo que implementa a regra. Os caminhos partem de `src/`.

## Viagens

Código: `app/Services/Trips/TripService.php`, `app/Models/Trip.php` e `app/Http/Requests/Trips/TripRequest.php`.

### Status

Por padrão, o status segue o relógio:

| Momento | Status |
| --- | --- |
| Antes da saída | Agendada |
| Da saída até a chegada | Em andamento |
| A partir da chegada | Concluída |

- Na edição, o administrador pode escolher um status à mão ou voltar ao automático. O escolhido à mão vale mais e não acompanha mais o relógio.
- "Cancelada" só existe quando é escolhida à mão.
- Toda viagem nova começa no automático.
- A regra existe em dois lugares, que precisam mudar juntos: `Trip::status()` e o filtro em SQL `TripService::filterByStatus()`.

### O que impede salvar

As regras são conferidas nesta ordem, e a primeira que falhar vira a mensagem de erro:

1. O motorista precisa ter CNH.
2. A categoria não pode ser só A (moto).
3. Veículo com capacidade acima de 8 exige categoria D, E, AD ou AE.
4. A CNH precisa valer até o dia da chegada, inclusive.
5. O veículo não pode estar em outra viagem no mesmo período.
6. O motorista não pode estar em outra viagem no mesmo período.

Detalhes:

- Uma viagem salva como Cancelada pula essas seis regras.
- Viagens que só se encostam (uma chega na hora em que a outra sai) não conflitam.
- Viagens marcadas à mão como Cancelada ou Concluída não ocupam a agenda. As automáticas que já terminaram ainda contam, o que só afeta cadastros no passado.

### Campos

- A chegada precisa ser depois da saída.
- O valor da passagem é opcional e segue o formato brasileiro. O ponto é sempre separador de milhares: `1.500` vale 1500.

## Veículos

Código: `app/Services/Vehicles/VehicleService.php` e `app/Http/Requests/Vehicles/VehicleRequest.php`.

- Prefixo e placa são únicos.
- A placa pode ser antiga (`ABC-1234`) ou Mercosul (`ABC1D23`). É salva em maiúsculas e sem hífen.
- O ano vai de 1950 até o próximo ano.
- Veículo com viagens não pode ser excluído.

## Motoristas

Código: `app/Services/Drivers/DriverService.php`, `app/Http/Requests/Drivers/DriverRequest.php` e `app/Rules/Cpf.php`.

- Idade mínima de 18 anos.
- CPF, matrícula e número da CNH são únicos. O CPF tem os dígitos verificadores conferidos.
- CPF, CEP e telefone são salvos só com números.
- Quem não tem CNH pode ser cadastrado, e os campos dela ficam vazios.
- CNH vencida é aceita no cadastro de propósito: a validade é conferida ao montar a viagem.
- A foto é opcional: JPG, PNG ou WEBP, até 2 MB. Ao trocar a foto ou excluir o motorista, o arquivo antigo é apagado.
- Motorista com viagens não pode ser excluído.

## Usuários administradores

Código: `app/Services/Users/UserService.php` e `app/Models/User.php`.

- Todo usuário novo começa com senha provisória e fica como "Aguardando primeiro acesso" até trocá-la.
- Informar uma senha na edição cria uma nova senha provisória. Em branco, mantém a atual.
- Ninguém pode bloquear nem excluir a si mesmo.
- A exclusão é lógica (_soft delete_): a linha continua no banco, e o e-mail fica livre para um novo cadastro.

## Autenticação

Código: `app/Services/Auth/` e `app/Http/Middleware/`.

- Cinco tentativas erradas com o mesmo e-mail e IP bloqueiam o login por 5 minutos, mesmo com a senha certa.
- O aviso de usuário bloqueado só aparece para quem acerta a senha. Com a senha errada, a mensagem é sempre "E-mail ou senha incorretos.".
- Quem é bloqueado enquanto está logado sai do sistema na próxima página que abrir.
- No primeiro acesso, a nova senha precisa ter pelo menos 8 caracteres e ser diferente da provisória. Até a troca, só é possível sair do sistema.
- As senhas são salvas com hash bcrypt.

## Sino de notificações

Código: `app/Services/Notifications/NotificationService.php`.

| Aviso | Quando aparece |
| --- | --- |
| Viagem saindo em breve | A viagem está Agendada e sai nas próximas 24 horas |
| CNH vencida na viagem | A CNH vence antes do dia da chegada de uma viagem que ainda não terminou |
| CNH vencendo ou vencida | A CNH vence em até 30 dias ou já venceu |

- Os avisos são calculados a cada página. O banco guarda só quais deles cada usuário já viu.
- Abrir o sino marca todos como vistos. Se a situação muda (por exemplo, a viagem troca de horário), o aviso volta como novo.
- "CNH vencida na viagem" pode acontecer mesmo com a regra ao salvar, porque a CNH do motorista pode ser editada depois.

## Estatísticas

Código: `app/Services/Statistics/TripStatisticsService.php`.

- Contam as viagens que saem no ano escolhido, no horário de São Paulo, por status e por mês.
- A média mensal do ano atual divide pelos meses até o atual. Nos outros anos, divide por 12.

## Listas

Todas têm busca, filtros e 15 itens por página. Um filtro com valor inválido na URL é ignorado, sem erro.
