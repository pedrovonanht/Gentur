import { LEAVE_TRANSITION_MS } from "./transition";

// Item do menu lateral sem tela: clicar abre um popup explicando o porquê.
// $refs: "trigger" (o item) e "dismissButton" (o "Entendi").
export default function comingSoonItem() {
  let lowerTimer = null;

  return {
    open: false,
    raised: false,

    toggle() {
      if (this.open) {
        this.close();
      } else {
        this.openPopup();
      }
    },

    openPopup() {
      clearTimeout(lowerTimer);
      this.raised = true;
      this.open = true;

      this.$nextTick(() => {
        this.$refs.dismissButton.focus();
      });
    },

    // O item só desce quando o fundo termina de sumir; antes disso o fundo piscaria por cima dos outros itens
    close() {
      this.open = false;
      this.$refs.trigger.focus();

      lowerTimer = setTimeout(() => {
        this.raised = false;
      }, LEAVE_TRANSITION_MS);
    },
  };
}
