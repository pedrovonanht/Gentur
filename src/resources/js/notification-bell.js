import axios from "axios";

// O sino das telas admin. Abrir o painel avisa o servidor (PATCH, resposta 204) que o usuário viu os avisos;
// o servidor guarda isso por usuário. O número vermelho do sino some na hora, mas os avisos novos seguem
// destacados na lista até a página recarregar, para a pessoa ver quais eram.
// markAsReadUrl: a rota que marca os avisos como vistos. newCount: quantos avisos o usuário ainda não viu.
const MAX_COUNT_SHOWN = 9;

// A transição de saída do fundo escurecido (x-transition) dura 150ms; esta folga garante que ela termine
// (o mesmo valor e o mesmo motivo de filter-menu.js)
const LEAVE_TRANSITION_MS = 200;

export default function notificationBell(markAsReadUrl, newCount) {
  let lowerTimer = null;

  return {
    open: false,
    raised: false, // o sino fica acima do resto da página; dura um pouco mais que "open" (ver close)
    unseenCount: newCount, // o número no sino

    get hasUnseen() {
      return this.unseenCount > 0;
    },

    // Acima de 9 o número não cabe no círculo: mostra "9+"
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

    // O sino só desce (raised = false) quando o fundo termina de sumir: se descesse junto,
    // o fundo ainda visível passaria por cima do sino e piscaria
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
