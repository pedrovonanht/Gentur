// Listas (ex.: comodidades marcadas) são copiadas à parte:
// sem isso, marcar uma caixa alteraria o modelo em branco e o registro da linha.
function copyFormValues(values) {
  const copy = {};

  for (const [field, value] of Object.entries(values)) {
    copy[field] = Array.isArray(value) ? [...value] : value;
  }

  return copy;
}

// Estado das telas de cadastro com painel lateral (usuários, veículos e motoristas).
// O servidor entrega o estado inicial (ver CrudPanelState); se o formulário voltou com erro de validação, o painel já vem aberto.
// O mode ("create", "edit" ou "details") é a única fonte da verdade sobre o que o painel mostra.
export default function crudPage({
  createUrl,
  blank,
  mode,
  open,
  item,
  values,
}) {
  return {
    panelOpen: open,
    mode,
    item,
    form: copyFormValues({ ...blank, ...values }),
    deleting: null,

    get formAction() {
      return this.mode === "edit" ? this.item.updateUrl : createUrl;
    },

    openCreate() {
      this.mode = "create";
      this.item = null;
      this.form = copyFormValues(blank);
      this.panelOpen = true;
    },

    openEdit(record, sectionId = null) {
      this.mode = "edit";
      this.item = record;
      this.form = copyFormValues({ ...blank, ...record.values });
      this.panelOpen = true;

      if (sectionId) {
        this.scrollToSection(sectionId);
      }
    },

    openDetails(record) {
      this.mode = "details";
      this.item = record;
      this.panelOpen = true;
    },

    // Espera o painel aparecer, senão a seção ainda está escondida e não há para onde rolar
    scrollToSection(sectionId) {
      this.$nextTick(() => {
        document.getElementById(sectionId)?.scrollIntoView({ block: "start" });
      });
    },

    closePanel() {
      this.panelOpen = false;
    },

    askDelete(record) {
      this.deleting = record;
    },

    cancelDelete() {
      this.deleting = null;
    },

    // Esc fecha só a camada de cima: o modal, se estiver aberto; senão o painel
    escape() {
      if (this.deleting) {
        this.cancelDelete();
      } else {
        this.closePanel();
      }
    },
  };
}
