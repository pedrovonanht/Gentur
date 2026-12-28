import { LEAVE_TRANSITION_MS } from "./transition";

// Painel de filtros: só filtra quando o usuário clica em "Aplicar", enviando o formulário (x-ref="form") por GET.
// initialChoices: a opção escolhida em cada grupo, vinda da URL (parâmetro => valor; "" = Todos).
export default function filterMenu(initialChoices = {}) {
  let lowerTimer = null;

  return {
    open: false,
    raised: false,
    chosen: { ...initialChoices },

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

    // O menu só desce quando o fundo termina de sumir; antes disso o fundo
    // ficaria atrás da busca e dos cartões, que "acenderiam" de uma vez
    close() {
      this.open = false;
      this.$refs.form.reset();
      this.chosen = { ...initialChoices };

      lowerTimer = setTimeout(() => {
        this.raised = false;
      }, LEAVE_TRANSITION_MS);
    },

    // Um radio não desmarca sozinho: clicar de novo na opção já escolhida marca "Todos".
    // Um grupo sem "Todos" mantém a escolha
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

    // "Todos" e datas em branco têm valor vazio; tirá-los dos dados enviados evita "?type=" solto na URL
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
