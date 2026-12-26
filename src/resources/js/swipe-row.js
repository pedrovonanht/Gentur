// Linha de lista que desliza para a esquerda e mostra botões de ação (usada no celular).
// Funciona com dedo, caneta e mouse (pointer events). A linha usa "touch-pan-y" no CSS:
// o navegador cuida só da rolagem vertical e o gesto horizontal chega aqui.
const ACTIONS_WIDTH = 128; // dois botões de 64px
const OPEN_THRESHOLD = 40; // quanto precisa deslizar para a linha abrir
const TAP_TOLERANCE = 5; // movimento menor que isso ainda conta como toque

export default function swipeRow({ record }) {
  return {
    record, // dados da linha, entregues aos botões de editar e deletar
    revealed: false, // botões de ação à mostra
    dragOffset: null, // posição da linha durante o arraste; null = sem arraste
    startX: 0,
    startOffset: 0,
    moved: false,

    // Onde a linha fica parada: aberta (botões à mostra) ou fechada
    get restingOffset() {
      return this.revealed ? -ACTIONS_WIDTH : 0;
    },

    // Posição da linha: acompanha o dedo no arraste; parada, fica no repouso
    get offset() {
      if (this.dragOffset !== null) {
        return this.dragOffset;
      }

      return this.restingOffset;
    },

    get rowStyle() {
      return { transform: `translateX(${this.offset}px)` };
    },

    startDrag(event) {
      // Dedo e caneta chegam como botão 0; no mouse só vale o botão principal
      if (event.button !== 0) {
        return;
      }

      this.startX = event.clientX;
      this.startOffset = this.restingOffset;
      this.moved = false;
      this.dragOffset = this.startOffset;
      event.currentTarget.setPointerCapture(event.pointerId);
    },

    drag(event) {
      if (this.dragOffset === null) {
        return;
      }

      const distance = event.clientX - this.startX;

      if (Math.abs(distance) > TAP_TOLERANCE) {
        this.moved = true;
      }

      const newOffset = this.startOffset + distance;
      this.dragOffset = Math.min(0, Math.max(-ACTIONS_WIDTH, newOffset));
    },

    endDrag() {
      if (this.dragOffset === null) {
        return;
      }

      if (this.moved) {
        this.revealed = this.endsOpenAfterDrag();
      }

      this.dragOffset = null;

      if (this.revealed) {
        this.announceOpened();
      }
    },

    // Fechada: abre se deslizou para a esquerda o bastante.
    // Aberta: continua aberta, a menos que tenha sido puxada de volta o bastante.
    endsOpenAfterDrag() {
      if (this.revealed) {
        const pulledBack = this.dragOffset - this.startOffset;
        return pulledBack < OPEN_THRESHOLD;
      }

      const slidLeft = this.startOffset - this.dragOffset;
      return slidLeft >= OPEN_THRESHOLD;
    },

    // Um toque (sem arraste) abre ou fecha. O clique que termina um arraste é ignorado
    tap() {
      if (this.moved) {
        this.moved = false;
        return;
      }

      if (this.revealed) {
        this.close();
      } else {
        this.reveal();
      }
    },

    // Abre a linha. Também é o que acontece quando o foco chega por Tab nos botões escondidos
    reveal() {
      this.revealed = true;
      this.announceOpened();
    },

    close() {
      this.revealed = false;
    },

    // Só uma linha fica aberta: as outras ouvem este aviso e fecham
    announceOpened() {
      window.dispatchEvent(
        new CustomEvent("swipe-row-opened", { detail: this.$root }),
      );
    },

    closeIfAnotherOpened(openedRow) {
      if (openedRow !== this.$root) {
        this.revealed = false;
      }
    },
  };
}
