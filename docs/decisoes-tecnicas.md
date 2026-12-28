# Decisões Técnicas

As escolhas que mais moldaram o projeto, com o motivo e o que foi descartado.

## Planejamento

### Engenharia antes do código

Antes de programar, modelei o banco em duas etapas: um diagrama ER conceitual, para pensar nas entidades e nas funcionalidades, e depois o modelo lógico, com tipos e relações. Cada etapa do trabalho virou uma issue, com contexto e tarefas. Mesmo sabendo que o modelo ainda mudaria, planejar ajudou a entender os requisitos, a pensar em ideias extras e a começar cada funcionalidade com um escopo claro.

O resultado está em [banco-de-dados.md](banco-de-dados.md).

## Arquitetura

### Formulários com redirecionamento, e não uma API para tudo

O desafio pede um monolito e um só endpoint JSON. Por isso as telas seguem o padrão do Laravel: o formulário envia, o servidor salva e redireciona.

- **Descartado:** um front em React consumindo uma API, que traria mais uma camada para integrar.
- **Custo:** um aplicativo móvel exigiria novos endpoints.

### Camada de Services

As pastas são as padrão do Laravel, mais `app/Services`, que concentra as regras de negócio. Os controllers ficam curtos: recebem a requisição, chamam o service e escolhem a resposta. Cada regra tem um lugar certo para ser lida e alterada, e pode ser reaproveitada, por exemplo: a tela de viagens e a API usam a mesma listagem de `TripService`.

### Padronização do ambiente com containers

Desde o início do projeto quis padronizar o ambiente de desenvolvimento com containers, para facilitar o compartilhamento dele com os avaliadores. O objetivo é com um comando subir todo o setup e a infra necessária (incluindo o seed dos dados) e deixar o projeto pronto e fácil de testar.

### Docker próprio, e não o Laravel Sail

Decidi por um Compose próprio, bastando ter Docker para rodar o projeto, com a vantagem de que cada serviço fica explícito em `infra/`.

- **Descartado:** usar o pacote Laravel Sail, que daria menos transparência sobre o ambiente de desenvolvimento escolhido.

## Viagens

### Status automático, com escolha manual

Ninguém precisa lembrar de concluir uma viagem, mas o administrador pode corrigir quando a realidade foge do horário. A coluna `status` guarda só a escolha manual, e `null` significa automático.

- **Diferença do design:** "Agendada" foi acrescentada para a viagem que ainda não saiu.
- **Custo:** a regra existe em PHP e em SQL, e as duas versões precisam mudar juntas.

### Horário de chegada nos formulários

O requisito pede o horário de chegada, mas o campo não aparece nos formulários do Figma. Ele foi incluído, com a confirmação dos avaliadores.

## Usuários e segurança

### Um só nível de acesso

Todo administrador tem as mesmas permissões, também com a confirmação dos avaliadores. O primeiro é criado por um seeder.

### Exclusão lógica de usuários

A linha do usuário excluído continua no banco, para não quebrar referências de uma futura auditoria. O e-mail pode ser usado de novo graças a um índice único parcial, que ignora os excluídos.

### Aviso de bloqueio só com a senha certa

Se o aviso aparecesse sempre, qualquer pessoa poderia descobrir que um e-mail tem cadastro e está bloqueado.

### API pública, sem dados sensíveis

O desafio não pede autenticação na API. A rota só lê dados, e o JSON deixa de fora os dados pessoais do motorista. Se precisasse expor dados sensíveis, usaria tokens com o Laravel Sanctum.

- **Descartado:** exigir a sessão do painel, porque dificultaria o uso fora do navegador.

## Sino de notificações

### Avisos calculados, não gravados

Os avisos são calculados na hora, a partir dos motoristas e das viagens. O banco guarda só o que não dá para calcular: quais deles cada usuário já viu.

- **Sempre atualizado:** se a CNH é renovada ou a viagem é cancelada, o aviso some sozinho, sem tarefa agendada nem sincronização.
- **Poucos dados:** cada leitura é só o usuário e uma chave, como `license-expiring:7:2027-01-12` (motorista 7 e validade da CNH). Se a validade muda, a chave muda, e o aviso volta como novo.
- **Custo:** as consultas rodam a cada página, um preço baixo para um painel administrativo.

## Interface

### Diferenças em relação ao Figma

| No Figma | No sistema | Motivo |
| --- | --- | --- |
| Foto do administrador no topo | Iniciais do nome | O cadastro de usuário não tem foto |
| "Tipo de ônibus" no cadastro | "Tipo de veículo" | A lista já usa esse nome, e há vans e micro-ônibus |
| Clientes, Contratos e Pacotes no menu | Aviso "Em breve" | Não têm requisito no desafio |

## Qualidade e desenvolvimento com IA

### Quality gate antes das funcionalidades

Montei um quality gate antes de desenvolver as telas: estilo, análise estática e testes, conferidos pelo GitHub Actions em cada pull request. Depois, somei a auditoria de dependências. O código passa pelo mesmo filtro, seja escrito por mim ou por uma IA, e os problemas aparecem antes da revisão.

### Guardrails para a IA

Para usar o Claude Code sem perder o controle do código, defini limites claros no [CLAUDE.md](../CLAUDE.md) e nas skills. A IA deve perguntar em vez de presumir, não pode alterar testes existentes para fazê-los passar e precisa corrigir a causa de um aviso, em vez de silenciá-lo. O resultado é um código mais previsível, padronizado e fácil de revisar.

### Desenvolvimento em etapas, com refatoração fixa

Cada etapa tem um só foco: testes, backend, tela e refatoração. Isso mantém as revisões pequenas e o código legível, porque teste passando não garante código fácil de ler. O fluxo completo está em [desenvolvimento.md](desenvolvimento.md#fluxo-de-desenvolvimento-com-ia).

### Testes no Postgres, em banco separado

Os testes rodam no mesmo tipo de banco do sistema, e não em SQLite, que é o padrão do Laravel. Assim, diferenças entre os dois não escondem erros. O banco `gentur_test` evita que os testes apaguem os dados de desenvolvimento.

### Os mesmos scripts na máquina e no CI

O preparo do ambiente fica em `setup.sh` e `test`, e não nos arquivos do GitHub Actions. Assim, o ambiente local e o CI não divergem.

### Larastan no nível 8 desde o início

Em um projeto novo, começar com uma análise rígida custa pouco. Subir o nível depois custa caro.

## Limites conhecidos

- Não há registro de quem criou ou alterou cada dado.
- As fotos ficam no disco local. Um deploy com mais de um servidor pediria um armazenamento compartilhado, como o S3.
