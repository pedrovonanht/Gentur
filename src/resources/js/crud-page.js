// Estado das telas de cadastro com painel lateral (hoje usuários; veículos e motoristas vão reaproveitar).
// A página Blade entrega o estado inicial: createUrl, os campos em branco (blank) e,
// quando o formulário volta com erro de validação, o painel já aberto (open, item, values).
export default function crudPage({
  createUrl,
  blank,
  open = false,
  item = null,
  values = {},
}) {
  return {
    panelOpen: open,
    editing: item, // null = criando; senão o registro { id, label, updateUrl, deleteUrl, values }
    form: { ...blank, ...values }, // valores dos campos do formulário
    deleting: null, // registro que aguarda a confirmação da exclusão

    get formAction() {
      return this.editing ? this.editing.updateUrl : createUrl;
    },

    openCreate() {
      this.editing = null;
      this.form = { ...blank };
      this.panelOpen = true;
    },

    openEdit(record) {
      this.editing = record;
      this.form = { ...blank, ...record.values };
      this.panelOpen = true;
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
