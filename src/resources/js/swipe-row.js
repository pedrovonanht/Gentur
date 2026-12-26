// Linha de lista que desliza para a esquerda e mostra botões de ação (usada no celular).
// Funciona com dedo, caneta e mouse (pointer events). A linha usa "touch-pan-y" no CSS:
// o navegador cuida só da rolagem vertical e o gesto horizontal chega aqui.
const ACTIONS_WIDTH = 128; // dois botões de 64px
const OPEN_THRESHOLD = 40; // quanto precisa deslizar para a linha abrir
const TAP_TOLERANCE = 5; // movimento menor que isso ainda conta como toque

let rowsCreated = 0; // dá um número a cada linha, para elas se reconhecerem no aviso "abri"

export default function swipeRow({ record }) {
  rowsCreated += 1;

  return {
    id: rowsCreated,
    record, // dados da linha, entregues aos botões de editar e deletar
    revealed: false, // botões de ação à mostra
    dragOffset: null, // posição da linha durante o arraste; null = sem arraste
    startX: 0,
    startOffset: 0,
    moved: false,

    // Posição da linha: acompanha o dedo no arraste; parada, fica aberta ou fechada
    get offset() {
      if (this.dragOffset !== null) {
        return this.dragOffset;
      }

      return this.revealed ? -ACTIONS_WIDTH : 0;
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
      this.startOffset = this.revealed ? -ACTIONS_WIDTH : 0;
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
        const distanceOpened = this.startOffset - this.dragOffset;
        const wasClosed = !this.revealed;

        // Fechada: abre se deslizou o bastante. Aberta: fecha se puxou de volta o bastante
        this.revealed = wasClosed
          ? distanceOpened >= OPEN_THRESHOLD
          : distanceOpened > -OPEN_THRESHOLD;
      }

      this.dragOffset = null;

      if (this.revealed) {
        this.announceOpened();
      }
    },

    // Um toque (sem arraste) abre ou fecha. O clique que termina um arraste é ignorado
    tap() {
      if (this.moved) {
        this.moved = false;
        return;
      }

      this.revealed = !this.revealed;

      if (this.revealed) {
        this.announceOpened();
      }
    },

    // Quem chega aqui por Tab não vê os botões: abre a linha para eles aparecerem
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
        new CustomEvent("swipe-row-opened", { detail: this.id }),
      );
    },

    closeIfAnotherOpened(openedRowId) {
      if (openedRowId !== this.id) {
        this.revealed = false;
      }
    },
  };
}
