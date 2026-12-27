---
name: tdd-front
description: "Etapa do front no TDD: cria a view Blade a partir do design no Figma para os testes pendentes passarem, sem alterar testes. Use quando o usuário pedir /tdd-front ou a view de uma funcionalidade."
argument-hint: "[funcionalidade] [caminho dos testes] [link da tela no Figma] [pendências do green, opcional]"
disable-model-invocation: true
---
 
# Tarefa
 
Crie a view da funcionalidade abaixo com Blade, seguindo o design do Figma. Ainda estamos na etapa green do TDD: os testes de integração já foram escritos, o backend está pronto e os testes que ainda falham devem depender só da view.
 
Funcionalidade, design, testes e contexto: $ARGUMENTS
 
Se a funcionalidade não foi informada, pergunte qual é. Se o caminho dos testes não foi informado, procure os testes da funcionalidade e diga quais encontrou.
 
# Referências visuais
 
- Arquivo do projeto no Figma: https://www.figma.com/design/FZZOigZgjlB2jllZrRz4Jf/Tour_projetos--Copy-
- Use o link da tela informado na tarefa, que contém o `node-id`. Se só houver o arquivo, procure a tela da funcionalidade e confirme com o usuário antes de implementar.
- Leia o design com o MCP do Figma: a imagem da tela, as medidas, as cores e os textos. O código que o MCP sugerir é só referência; adapte-o ao Blade e aos estilos do projeto.
- Use o MCP do Chrome para abrir o site local, comparar a página com o design e ver erros no console.
- Se um dos MCPs não estiver disponível, avise. Sem o Figma, peça uma imagem da tela em vez de inventar o design.
 
# Como trabalhar
 
1. Rode os testes e liste os que falham por falta da view. Se algum falhar por outro motivo, pare e avise.
2. Leia o controller, a rota e os testes para saber o nome da view, os dados que ela recebe e os campos que o formulário envia. Veja também os layouts, componentes e estilos que já existem, e reaproveite-os.
3. Analise o design e apresente um checklist curto: a estrutura da página, o que será reaproveitado e o que será criado.
4. Crie a view.
5. Rode os testes da funcionalidade até passarem e depois a suíte completa.
6. Abra a página no Chrome, compare com o design e corrija as diferenças. Confira também uma largura de celular e o fluxo principal, incluindo as mensagens de erro. Se precisar entrar no sistema, use um usuário de teste do banco local.
7. Termine com o resumo descrito em "Resumo final".
 
# Limites
 
- Não altere o backend (rotas, controllers, services, middleware, models, migrations). Se a view precisar de algo que ele não oferece, pare e pergunte.
- Se o design e os testes discordarem, por exemplo em um texto ou campo, pergunte qual vale.
- Se o design mostrar algo que o backend ainda não faz, não invente o comportamento. Cite no resumo.
 - Se faltar algum dado na view, não crie helper nem consulta para buscá-lo. Pare, mostre como as outras telas recebem esse tipo de dado e pergunte.
 
# HTML e Blade
 
- Use HTML semântico: `main`, `form`, `label`, `button` e títulos na ordem certa.
- Todo campo tem um `label` ligado a ele. Mostre os erros de validação perto do campo.
- Em formulários, use `@csrf` e mantenha com `old()` o que o usuário digitou, exceto senhas.
- Exiba dados com `{{ }}`. Não use `{!! !!}`, que imprime HTML sem proteção.
- Prefira `@if`, `@foreach` e `@error` a expressões PHP compactas.
- Não coloque regra de negócio nem consulta ao banco na view.
- Extraia um componente só quando o trecho se repetir.
 
# Menus, modais e painéis com fundo escurecido
 
Todo menu, modal ou painel que escurece a página (filtro, sino de notificações) precisa subir acima do resto com um `z-index`. **Esse `z-index` nunca acompanha `open` direto:** ele desce junto com o `x-show`, e o fundo, que ainda está sumindo na transição de saída, passa por cima do botão e pisca.
 
- Use um estado `raised` separado de `open`. Ao abrir: `clearTimeout`, `raised = true`, `open = true`. Ao fechar: `open = false` e, num `setTimeout` de `LEAVE_TRANSITION_MS` (200ms, um pouco mais que os 150ms do `x-transition`), `raised = false`. A classe do `z-index` usa `raised`, não `open`.
- Reabrir antes do fim do tempo cancela a descida (`clearTimeout`).
- Copie o padrão de `src/resources/js/filter-menu.js` ou `src/resources/js/notification-bell.js` e cubra com um teste Vitest com `vi.useFakeTimers()`: `raised` segue verdadeiro depois de fechar e cai após o tempo.
- No Chrome, confira o piscar: feche o painel e leia o `z-index` do contêiner logo depois (deve seguir alto) e após 300ms (deve voltar ao normal).
 
# Resumo final
 
Escreva na conversa, de forma breve:
 
- o resultado dos testes;
- o que foi conferido no navegador e as diferenças que restaram em relação ao design;
- como a view se liga ao backend: qual controller a retorna, que dados ela recebe e para onde o formulário envia;
- o papel de cada arquivo criado, em uma frase;
- as diretivas do Blade usadas e o que cada uma faz.