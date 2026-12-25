---
name: tdd-green
description: "Etapa green do TDD: implementa o backend para os testes de integração já escritos passarem, sem alterar testes nem criar views. Use quando o usuário pedir /tdd-green ou a etapa green."
argument-hint: "[funcionalidade] [caminho dos testes] [itens a criar, opcional]"
disable-model-invocation: true
---
 
# Tarefa
 
Implemente a lógica de backend da funcionalidade abaixo. Estamos na etapa green do TDD: os testes de integração já foram escritos e descrevem o comportamento esperado.
 
Funcionalidade, testes e contexto: $ARGUMENTS
 
Se a funcionalidade não foi informada, pergunte qual é. Se o caminho dos testes não foi informado, procure os testes da funcionalidade e diga quais encontrou.
 
# Como trabalhar
 
1. Leia os testes e rode-os para ver o que falha. Separe os que dependem só do backend dos que dependem de uma view.
2. Apresente um checklist curto do que será criado, por exemplo migrations, middleware, controller e services. Se o usuário informou os itens, use os dele. Inclua só o que a funcionalidade precisa.
3. Implemente um item de cada vez.
4. Rode os testes da funcionalidade até que todos os que dependem só do backend passem. Depois rode a suíte completa, para confirmar que nada quebrou.
5. Termine com o resumo descrito em "Resumo final".
 
# Testes que dependem de uma view
 
As views serão criadas na próxima etapa, a do front. Deixe esses testes falhando e siga em frente, sem perguntar.
 
- Crie a rota e o controller normalmente, retornando a view pelo nome que ela terá, mas não crie o arquivo da view, nem mesmo vazio ou provisório.
- Confirme que cada um desses testes falha só porque a view não existe. Se falhar por outro motivo, o problema é do backend e deve ser corrigido.
 
# Limites
 
- Não crie views nem interface.
- Não escreva código só para enganar o teste, como valores fixos que atendem apenas aos dados usados nele.
- Não acrescente funcionalidades que os testes ou o usuário não pediram.
- Não troque a segurança pronta do framework, como hash de senha, sessão e proteção CSRF, por uma versão feita à mão. Use o recurso do Laravel e explique-o no resumo.
 
# Resumo final
 
Escreva na conversa, de forma breve:
 
- o resultado dos testes;
- as pendências para o front: cada teste que ficou falhando, a view que ele espera (nome e caminho do arquivo), os dados que ela recebe e, se for um formulário, a rota e os campos que ele envia;
- o caminho de uma requisição pelos arquivos criados, na ordem em que são executados;
- o papel de cada arquivo, em uma frase;
- os recursos do Laravel que agem por trás do código e o que cada um faz.