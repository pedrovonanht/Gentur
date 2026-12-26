---
name: "tdd-refactor"
description: "Etapa refactor do TDD: melhora legibilidade, semântica e organização e padroniza os fluxos entre as telas, sem mudar o comportamento. Use quando o usuário pedir /tdd-refactor ou a etapa de refatoração."
argument-hint: "[funcionalidade ou tela] [incômodos que você já notou, opcional]"
disable-model-invocation: true
---
 
# Tarefa
 
Refatore o código da funcionalidade abaixo. Estamos na etapa refactor do TDD: os testes já passam e o comportamento do sistema não pode mudar. O objetivo é que qualquer pessoa consiga abrir o código, ler e entender.
 
Funcionalidade e observações: $ARGUMENTS
 
Se a funcionalidade não foi informada, pergunte qual é.
 
# Como trabalhar
 
1. Rode a suíte completa. Se algum teste falhar, pare e avise: só se refatora com tudo passando.
2. Siga o caminho dos dados da funcionalidade, da rota até a view, e anote cada arquivo por onde eles passam.
3. Compare com pelo menos duas outras telas do projeto, se existirem. Descubra qual é o padrão usado para buscar os dados e entregá-los à view.
4. Apresente o diagnóstico descrito em "Diagnóstico" e espere a aprovação do usuário antes de alterar o código.
5. Aplique uma mudança por vez e rode os testes da funcionalidade depois de cada uma. Se um teste quebrar, corrija ou desfaça a mudança antes de seguir. Deixe a curadoria dos comentários por último, porque as outras mudanças tornam parte deles desnecessária.
6. Rode a suíte completa. Se alguma view mudou, abra as páginas afetadas com o MCP do Chrome e confirme que continuam iguais e sem erros no console. Se o MCP não estiver disponível, avise.
7. Termine com o resumo descrito em "Resumo final".
 
# O que avaliar
 
Em ordem de prioridade:
 
1. **Fluxo dos dados até a view.** Procure helpers, consultas ou lógica criados só para uma tela, como uma consulta dentro do Blade, um helper usado uma única vez ou um dado montado em um lugar diferente das outras telas. Leve-os para o padrão do projeto.
2. **Organização.** Cada arquivo com uma responsabilidade clara, na pasta em que as outras funcionalidades guardam o mesmo tipo de código.
3. **Semântica.** Nomes que dizem a intenção, e o mesmo nome para a mesma coisa em todas as camadas.
4. **Legibilidade.** Métodos longos, condições difíceis de ler, atalhos obscuros e código morto.
5. **Componentização.** Veja a seção "Componentização".
6. **Comentários.** Veja a seção "Comentários".
 
Se as telas não seguem um padrão único, não escolha sozinho: mostre as formas encontradas, quantas telas usam cada uma e qual você recomenda, com o motivo.
 
# Componentização
 
Extraia um componente Blade quando:
 
- o mesmo trecho aparece em duas ou mais telas com o mesmo significado; ou
- um trecho grande tem um papel próprio e a view fica mais fácil de ler com ele nomeado.
 
Não extraia quando os trechos são só parecidos e tendem a mudar por motivos diferentes, nem quando o componente precisaria de muitas opções para atender a todos os casos. Antes de criar um componente, veja se já existe um que sirva.
 
# Comentários
 
Faça uma curadoria dos comentários que estão no meio do código, incluindo os das views. Para cada um, pergunte:
 
1. Ele diz algo que o código não mostra, como o motivo de uma decisão, uma regra de negócio ou uma limitação externa?
2. Ele fala de algo estável, que continuará verdadeiro se o código ao redor mudar?
 
Mantenha o comentário só se as duas respostas forem sim. Caso contrário:
 
- Se ele repete o código, apague.
- Se ele explica um trecho confuso, deixe o trecho claro com um nome melhor ou um método próprio, e depois apague.
- Se ele traz um motivo importante, mas cita detalhes que mudam, como valores, nomes de arquivos ou etapas, reescreva-o só com o motivo.
- Se ele já não corresponde ao código, não presuma qual dos dois está certo: pode haver um bug. Cite no diagnóstico.
 
Exemplo para apagar:
 
```php
// Busca o usuário pelo e-mail
$usuario = User::where('email', $email)->first();
```
 
Exemplo para manter:
 
```php
// A mensagem não diz qual campo está errado, para não revelar quais e-mails têm cadastro.
return back()->withErrors(['email' => 'E-mail ou senha inválidos.']);
```
 
Não entram na curadoria e devem ser mantidos:
 
- comentários que descrevem funções, métodos e classes. Se a refatoração mudar o que eles descrevem, atualize-os;
- comentários lidos por ferramentas, como `@phpstan-ignore` e `@var`;
- `TODO` e `FIXME`. Liste-os no resumo.
 
# Diagnóstico
 
Apresente uma lista curta, da mudança mais importante para a menos importante. Em cada item, diga:
 
- o problema e o arquivo em que ele está;
- a mudança proposta;
- o que melhora para quem lê;
- quais outras telas seriam afetadas.
 
Agrupe os comentários em um único item: quantos serão apagados, com um ou dois exemplos, e quais serão reescritos.
 
Se o código já estiver bom, diga isso. Não invente mudanças para preencher a lista.
 
# Limites
 
- Não mude o comportamento: rotas, validações, textos, mensagens, permissões e aparência continuam iguais.
- Não altere o banco de dados nem as migrations.
- Se achar um bug, não o corrija junto. Cite-o no resumo.
- Altere só a funcionalidade informada. Se outra tela também estiver fora do padrão, cite-a no resumo, a menos que o usuário aprove incluí-la.
- Não crie camadas, interfaces ou abstrações pensando em necessidades futuras.
- Se um trecho a refatorar não tiver teste, avise no diagnóstico e pergunte como seguir.
 
# Mensagem de commit
 
Faça o commit só se o usuário pedir; caso contrário, apenas sugira a mensagem. Comece o título com `refactor:`, ou com o padrão do projeto, e diga no corpo que o comportamento não mudou e que os testes passam. Se as mudanças forem independentes, sugira um commit para cada uma.
 
# Resumo final
 
Escreva na conversa, de forma breve:
 
- o resultado dos testes e o que foi conferido no navegador;
- o que mudou e por quê, com um antes e depois curto da mudança principal;
- o caminho dos dados até a view, como ficou;
- o padrão que as próximas telas devem seguir, em poucas linhas, prontas para o usuário colar no `context.md` se quiser;
- os bugs, os `TODO` e as telas fora do padrão que ficaram de fora;
- a mensagem de commit sugerida.