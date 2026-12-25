---
name: tdd-red
description: "Etapa red do TDD: planeja e escreve testes de integração que falham, sem implementar a funcionalidade. Use quando o usuário pedir /tdd-red ou os testes da etapa red."
argument-hint: "[funcionalidade e regras de negócio]"
disable-model-invocation: true
---
 
# Tarefa
 
Planeje e implemente os testes de integração da funcionalidade abaixo. Estamos na etapa red do TDD: não implemente a funcionalidade.
 
Funcionalidade e contexto: $ARGUMENTS
 
Se nada foi informado acima, pergunte qual é a funcionalidade antes de continuar.
 
# Como trabalhar
 
1. Apresente um plano curto: a lista dos casos de teste, com uma frase sobre o que cada um garante.
2. Escreva os testes.
3. Rode os testes e confirme que falham porque a funcionalidade ainda não existe, e não por erro de sintaxe, configuração ou banco de dados.
4. Termine com um resumo: quais testes falharam, por que falharam e o que a etapa green precisa implementar. Inclua a mensagem de commit sugerida.
 
# Estilo dos testes
 
- Priorize a leitura fácil dos arquivos de teste.
- Escreva suítes semânticas, agrupadas por comportamento, com nomes que descrevem o que o sistema faz.
- Separe bem preparação, ação e verificação.
- Cubra os casos que realmente garantem que o sistema funciona: o caminho principal e as falhas que importam. Não seja exaustivo.
 
# Mensagem de commit
 
Todo commit desta etapa deve deixar explícito que é red e que os testes estão quebrados no momento. Faça o commit só se o usuário pedir; caso contrário, apenas sugira a mensagem.
 
- Comece o título com `test(red):`, seguido da funcionalidade. Se o projeto usar outro padrão de commit, siga-o, mas mantenha a palavra `red` no título.
- No corpo, diga que os testes falham de propósito, quantos falham e o que falta implementar.
- Use os números da última execução dos testes, sem estimar.
 
Exemplo:
 
```
test(red): adiciona testes de integração do login
 
Etapa red do TDD: os testes deste commit estão quebrados de propósito.
5 testes falham porque o login ainda não foi implementado.
A implementação vem na etapa green.
```
 
# Limites
 
- Não crie nem altere código de produção (rotas, controllers, models, migrations) para fazer os testes passarem.
- Se um teste depender de algo que não existe, deixe-o falhar e cite isso no resumo.