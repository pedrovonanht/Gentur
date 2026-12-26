# Próximos passos

Pontos que ficaram de fora de propósito em cada etapa e que precisam ser retomados.

## Etapa front (motoristas)

- O painel de detalhes do design (Home 4) não mostra matrícula nem CNH, mas o lápis de cada seção abre o formulário inteiro. O formulário de edição precisa ter todos os campos, inclusive a matrícula e a CNH (possui CNH, categoria, número e validade), para que a CNH possa ser editada.
- O botão do formulário muda conforme o modo: "Finalizar cadastro" ao criar e "Salvar alterações" ao editar.
- O formulário de detalhes (troca de foto) envia os campos ocultos `driver_id` e `panel=details`; o de edição envia só `driver_id`. É assim que o painel reabre no modo certo quando a validação falha.

## Viagens

- Ao criar ou editar uma viagem, recusar o motorista que não tem CNH ou cuja CNH vence antes da data da viagem. O cadastro de motoristas aceita CNH vencida de propósito.
- Ao deletar um motorista que já tem viagens, a chave estrangeira (`restrict`) impede a exclusão. Mostrar uma mensagem amigável em vez de deixar o erro do banco aparecer.

## Refatoração

- Padronizar o estado do painel lateral (`CrudPanelState` e `crud-page.js`) com um campo `mode` explícito (`create`, `edit` e `details`) em todas as telas de CRUD. Hoje o modo é deduzido de `item` ser nulo ou não, o que não comporta o painel de detalhes dos motoristas. O objetivo é deixar o objeto e o código mais claros, semânticos e organizados, sem remendos por tela.
