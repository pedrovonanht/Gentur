// Painel de filtros: abre sobre um fundo escurecido e só filtra quando o usuário clica em "Aplicar".
// O formulário (x-ref="form") é GET: as escolhas viram parâmetros da URL.
// initialChoices: a opção escolhida em cada grupo, vinda da URL (parâmetro => valor; "" = Todos).
export default function filterMenu(initialChoices = {}) {
  return {
    open: false,
    chosen: { ...initialChoices }, // o que está marcado agora em cada grupo

    toggle() {
      if (this.open) {
        this.close();
      } else {
        this.open = true;
      }
    },

    // Fechar sem aplicar descarta as escolhas feitas e volta ao que está na URL
    close() {
      this.open = false;
      this.$refs.form.reset();
      this.chosen = { ...initialChoices };
    },

    // Um radio não desmarca sozinho: clicar de novo na opção já escolhida marca "Todos" (sem filtro)
    choose(event) {
      const radio = event.target;
      const group = radio.name;
      const wasAlreadyChosen = this.chosen[group] === radio.value;

      if (wasAlreadyChosen && radio.value !== "") {
        const allOption = this.$refs.form.querySelector(
          `input[type=radio][name="${group}"][value=""]`,
        );

        allOption.checked = true;
        this.chosen[group] = "";
        return;
      }

      this.chosen[group] = radio.value;
    },

    // "Todos" tem valor vazio. Desligá-lo durante o envio evita "?type=" solto na URL
    skipEmptyChoices() {
      const radios = this.$refs.form.querySelectorAll("input[type=radio]");
      const emptyChoices = [...radios].filter((radio) => radio.value === "");

      emptyChoices.forEach((radio) => {
        radio.disabled = true;
      });

      // O navegador lê o formulário logo após este evento; religa depois (ex.: botão "voltar")
      setTimeout(() => {
        emptyChoices.forEach((radio) => {
          radio.disabled = false;
        });
      }, 0);
    },
  };
}
