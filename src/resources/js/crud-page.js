// Copia os valores do formulário. Listas (ex.: comodidades marcadas) são copiadas à parte:
// sem isso, marcar uma caixa alteraria o modelo em branco e o registro da linha.
function copyFormValues(values) {
  const copy = {};

  for (const [field, value] of Object.entries(values)) {
    copy[field] = Array.isArray(value) ? [...value] : value;
  }

  return copy;
}

// Telas que não mandam o modo (usuários e veículos) só têm cadastro e edição:
// com um registro no painel é edição; sem registro, cadastro.
function initialMode(mode, item) {
  if (mode) {
    return mode;
  }

  return item ? "edit" : "create";
}

// Estado das telas de cadastro com painel lateral (usuários, veículos e motoristas).
// A página Blade entrega o estado inicial: createUrl, os campos em branco (blank) e,
// quando o formulário volta com erro de validação, o painel já aberto (open, item, values).
// O painel tem três modos: "create" (cadastro), "edit" (formulário preenchido) e
// "details" (só leitura; usado pelos motoristas).
export default function crudPage({
  createUrl,
  blank,
  mode = null,
  open = false,
  item = null,
  values = {},
}) {
  return {
    panelOpen: open,
    mode: initialMode(mode, item),
    editing: item, // o registro { id, label, updateUrl, deleteUrl, values } aberto na edição ou nos detalhes
    form: copyFormValues({ ...blank, ...values }), // valores dos campos do formulário
    deleting: null, // registro que aguarda a confirmação da exclusão

    get formAction() {
      return this.mode === "edit" ? this.editing.updateUrl : createUrl;
    },

    openCreate() {
      this.mode = "create";
      this.editing = null;
      this.form = copyFormValues(blank);
      this.panelOpen = true;
    },

    // sectionId (opcional): o id da seção do formulário que deve ficar à vista, como no lápis dos detalhes
    openEdit(record, sectionId = null) {
      this.mode = "edit";
      this.editing = record;
      this.form = copyFormValues({ ...blank, ...record.values });
      this.panelOpen = true;

      if (sectionId) {
        this.scrollToSection(sectionId);
      }
    },

    openDetails(record) {
      this.mode = "details";
      this.editing = record;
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
