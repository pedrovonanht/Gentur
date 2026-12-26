// Copia os valores do formulário. Listas (ex.: comodidades marcadas) são copiadas à parte:
// sem isso, marcar uma caixa alteraria o modelo em branco e o registro da linha.
function copyFormValues(values) {
  const copy = {};

  for (const [field, value] of Object.entries(values)) {
    copy[field] = Array.isArray(value) ? [...value] : value;
  }

  return copy;
}

// Estado das telas de cadastro com painel lateral (usuários e veículos; motoristas vão reaproveitar).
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
    form: copyFormValues({ ...blank, ...values }), // valores dos campos do formulário
    deleting: null, // registro que aguarda a confirmação da exclusão

    get formAction() {
      return this.editing ? this.editing.updateUrl : createUrl;
    },

    openCreate() {
      this.editing = null;
      this.form = copyFormValues(blank);
      this.panelOpen = true;
    },

    openEdit(record) {
      this.editing = record;
      this.form = copyFormValues({ ...blank, ...record.values });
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
