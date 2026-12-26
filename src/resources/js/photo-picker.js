// Escolha de foto com prévia: mostra no círculo a imagem escolhida antes de enviar o formulário.
// Fica dentro do x-data da página (crudPage) e volta ao estado inicial quando o painel fecha, muda de modo ou de registro,
// porque o arquivo escolhido não deve "vazar" de um motorista para outro.
export default function photoPicker() {
  return {
    previewUrl: null, // endereço temporário da imagem escolhida; null = nada escolhido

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

    // Descarta a escolha: some a prévia e o campo de arquivo volta a ficar vazio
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
