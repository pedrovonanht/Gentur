import axios from "axios";
import { LEAVE_TRANSITION_MS } from "./transition";

const MAX_COUNT_SHOWN = 9;

// O sino das telas admin. Abrir o painel marca os avisos como vistos no servidor e zera o número do sino;
// na lista, os avisos novos seguem destacados até a página recarregar.
// markAsReadUrl: a rota que marca os avisos como vistos. newCount: quantos avisos o usuário ainda não viu.
export default function notificationBell(markAsReadUrl, newCount) {
  let lowerTimer = null;

  return {
    open: false,
    raised: false,
    unseenCount: newCount,

    get hasUnseen() {
      return this.unseenCount > 0;
    },

    get badgeText() {
      if (this.unseenCount > MAX_COUNT_SHOWN) {
        return `${MAX_COUNT_SHOWN}+`;
      }

      return String(this.unseenCount);
    },

    async toggle() {
      if (this.open) {
        this.close();
        return;
      }

      clearTimeout(lowerTimer);
      this.raised = true;
      this.open = true;

      if (this.hasUnseen) {
        await this.markAsRead();
      }
    },

    // O sino só desce quando o fundo termina de sumir; antes disso o fundo piscaria por cima dele
    close() {
      this.open = false;

      lowerTimer = setTimeout(() => {
        this.raised = false;
      }, LEAVE_TRANSITION_MS);
    },

    // Se o servidor falhar, o número volta e a próxima abertura tenta de novo
    async markAsRead() {
      const countBeforeOpening = this.unseenCount;
      this.unseenCount = 0;

      try {
        await axios.patch(markAsReadUrl);
      } catch {
        this.unseenCount = countBeforeOpening;
      }
    },
  };
}
