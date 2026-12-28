// Prévia da foto escolhida, dentro do x-data da página (crudPage).
// Limpa quando o painel fecha ou muda de modo ou de registro, para a foto não "vazar" de um motorista para outro.
export default function photoPicker() {
  return {
    previewUrl: null,

    init() {
      this.$watch("panelOpen", () => this.clear());
      this.$watch("mode", () => this.clear());
      this.$watch("item", () => this.clear());
    },

    get hasPreview() {
      return this.previewUrl !== null;
    },

    choose(event) {
      const chosenFile = event.target.files[0];

      this.releasePreview();

      if (chosenFile) {
        this.previewUrl = URL.createObjectURL(chosenFile);
      }
    },

    clear() {
      this.releasePreview();
      this.$refs.photoInput.value = "";
    },

    // O navegador guarda a imagem na memória até a URL ser liberada
    releasePreview() {
      if (this.previewUrl !== null) {
        URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = null;
      }
    },
  };
}
