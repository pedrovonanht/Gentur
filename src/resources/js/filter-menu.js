// A transição de saída do fundo escurecido (x-transition) dura 150ms; esta folga garante que ela termine
const LEAVE_TRANSITION_MS = 200;

// Painel de filtros: abre sobre um fundo escurecido e só filtra quando o usuário clica em "Aplicar".
// O formulário (x-ref="form") é GET: as escolhas viram parâmetros da URL.
// initialChoices: a opção escolhida em cada grupo, vinda da URL (parâmetro => valor; "" = Todos).
export default function filterMenu(initialChoices = {}) {
  let lowerTimer = null;

  return {
    open: false,
    raised: false, // o menu fica acima do resto da página; dura um pouco mais que "open" (ver close)
    chosen: { ...initialChoices }, // o que está marcado agora em cada grupo

    toggle() {
      if (this.open) {
        this.close();
      } else {
        this.openMenu();
      }
    },

    openMenu() {
      clearTimeout(lowerTimer);
      this.raised = true;
      this.open = true;
    },

    // Fechar sem aplicar descarta as escolhas feitas e volta ao que está na URL.
    // O menu só desce (raised = false) quando o fundo termina de sumir: se descesse junto,
    // o fundo ainda visível ficaria atrás da busca e dos cartões, que "acenderiam" de uma vez
    close() {
      this.open = false;
      this.$refs.form.reset();
      this.chosen = { ...initialChoices };

      lowerTimer = setTimeout(() => {
        this.raised = false;
      }, LEAVE_TRANSITION_MS);
    },

    // Um radio não desmarca sozinho: clicar de novo na opção já escolhida marca "Todos" (sem filtro).
    // Um grupo sem "Todos" (ex.: o ano das estatísticas) mantém a escolha
    choose(event) {
      const radio = event.target;
      const group = radio.name;
      const wasAlreadyChosen = this.chosen[group] === radio.value;

      if (wasAlreadyChosen && radio.value !== "") {
        const allOption = this.$refs.form.querySelector(
          `input[type=radio][name="${group}"][value=""]`,
        );

        if (allOption === null) {
          return;
        }

        allOption.checked = true;
        this.chosen[group] = "";
        return;
      }

      this.chosen[group] = radio.value;
    },

    // "Todos" tem valor vazio, e um campo de data em branco também. Tirá-los dos dados enviados evita "?type=" solto na URL.
    // O navegador dispara "formdata" ao montar o que vai ser enviado, e ali ainda dá para mexer
    removeEmptyChoices(event) {
      const radios = this.$refs.form.querySelectorAll("input[type=radio]");

      radios.forEach((radio) => {
        if (radio.checked && radio.value === "") {
          event.formData.delete(radio.name);
        }
      });

      const dateFields = this.$refs.form.querySelectorAll("input[type=date]");

      dateFields.forEach((dateField) => {
        if (dateField.value === "") {
          event.formData.delete(dateField.name);
        }
      });
    },
  };
}
