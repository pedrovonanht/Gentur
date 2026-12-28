// A transição de saída do fundo escurecido (x-transition) dura 150ms; esta folga garante que ela termine
// (o mesmo valor e o mesmo motivo de filter-menu.js)
const LEAVE_TRANSITION_MS = 200;

// Item do menu lateral cuja tela ainda não existe: clicar abre um popup que explica o porquê.
// Os $refs são "trigger" (o item do menu) e "dismissButton" (o botão "Entendi" do popup).
export default function comingSoonItem() {
  let lowerTimer = null;

  return {
    open: false,
    raised: false, // o item fica acima dos outros do menu; dura um pouco mais que "open" (ver close)

    toggle() {
      if (this.open) {
        this.close();
      } else {
        this.openPopup();
      }
    },

    // O foco vai para o "Entendi" depois que o popup aparece, para o teclado e o leitor de tela caírem nele
    openPopup() {
      clearTimeout(lowerTimer);
      this.raised = true;
      this.open = true;

      this.$nextTick(() => {
        this.$refs.dismissButton.focus();
      });
    },

    // O item só desce (raised = false) quando o fundo termina de sumir: se descesse junto,
    // o fundo ainda visível passaria por cima dos outros itens do menu e piscaria
    close() {
      this.open = false;
      this.$refs.trigger.focus();

      lowerTimer = setTimeout(() => {
        this.raised = false;
      }, LEAVE_TRANSITION_MS);
    },
  };
}
