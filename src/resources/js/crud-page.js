// Copia os valores do formulário. Listas (ex.: comodidades marcadas) são copiadas à parte:
// sem isso, marcar uma caixa alteraria o modelo em branco e o registro da linha.
function copyFormValues(values) {
  const copy = {};

  for (const [field, value] of Object.entries(values)) {
    copy[field] = Array.isArray(value) ? [...value] : value;
  }

  return copy;
}

// Estado das telas de cadastro com painel lateral (usuários, veículos e motoristas).
// O servidor entrega o estado inicial (ver CrudPanelState): createUrl, os campos em branco (blank) e,
// quando o formulário volta com erro de validação, o painel já aberto (open, mode, item, values).
// O mode é a única fonte da verdade sobre o que o painel mostra: "create" (cadastro), "edit" (formulário
// preenchido) ou "details" (só leitura; usado pelos motoristas). Esta função nunca o deduz de outro dado.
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
    item, // o registro aberto no painel (null no cadastro); o formato vem do RecordResource da tela
    form: copyFormValues({ ...blank, ...values }),
    deleting: null, // registro que aguarda a confirmação da exclusão

    get formAction() {
      return this.mode === "edit" ? this.item.updateUrl : createUrl;
    },

    openCreate() {
      this.mode = "create";
      this.item = null;
      this.form = copyFormValues(blank);
      this.panelOpen = true;
    },

    // sectionId (opcional): o id da seção do formulário que deve ficar à vista, como no lápis dos detalhes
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
