import { afterEach, describe, expect, it, vi } from "vitest";
import crudPage from "../../../resources/js/crud-page.js";

const blank = { name: "", amenities: [] };

const savedRecord = {
  id: 7,
  label: "Maria Souza",
  updateUrl: "/drivers/7",
  deleteUrl: "/drivers/7",
  values: { name: "Maria Souza", amenities: ["wc"] },
};

// O Alpine entrega $nextTick ao objeto da página; aqui ele roda o que recebe na hora
function makePanel(initialState = {}) {
  const panel = crudPage({
    createUrl: "/drivers",
    blank,
    mode: "create",
    open: false,
    item: null,
    values: {},
    ...initialState,
  });

  panel.$nextTick = (callback) => callback();

  return panel;
}

afterEach(() => {
  vi.unstubAllGlobals();
});

describe("crudPage", () => {
  describe("initial state", () => {
    it("starts closed, in create mode, with the blank form", () => {
      const panel = makePanel();

      expect(panel.panelOpen).toBe(false);
      expect(panel.mode).toBe("create");
      expect(panel.editing).toBeNull();
      expect(panel.form).toEqual(blank);
    });

    it("reopens with the record and with what was typed over the blank form", () => {
      const panel = makePanel({
        mode: "edit",
        open: true,
        item: savedRecord,
        values: { name: "Maria Editada" },
      });

      expect(panel.panelOpen).toBe(true);
      expect(panel.mode).toBe("edit");
      expect(panel.editing).toEqual(savedRecord);
      expect(panel.form).toEqual({ name: "Maria Editada", amenities: [] });
    });
  });

  describe("formAction", () => {
    it("sends the form to the create url in create mode", () => {
      expect(makePanel().formAction).toBe("/drivers");
    });

    it("sends the form to the record's update url in edit mode", () => {
      const panel = makePanel();

      panel.openEdit(savedRecord);

      expect(panel.formAction).toBe("/drivers/7");
    });
  });

  describe("openCreate", () => {
    it("opens the panel in create mode with a blank form and no record", () => {
      const panel = makePanel();
      panel.openEdit(savedRecord);
      panel.closePanel();

      panel.openCreate();

      expect(panel.panelOpen).toBe(true);
      expect(panel.mode).toBe("create");
      expect(panel.editing).toBeNull();
      expect(panel.form).toEqual(blank);
    });
  });

  describe("openEdit", () => {
    it("opens the panel in edit mode with the record's values over the blank form", () => {
      const panel = makePanel();

      panel.openEdit({ ...savedRecord, values: { name: "Maria Souza" } });

      expect(panel.panelOpen).toBe(true);
      expect(panel.mode).toBe("edit");
      expect(panel.editing.id).toBe(7);
      expect(panel.form).toEqual({ name: "Maria Souza", amenities: [] });
    });

    it("copies lists, so checking a box changes neither the record nor the blank form", () => {
      const panel = makePanel();

      panel.openEdit(savedRecord);
      panel.form.amenities.push("video");

      expect(savedRecord.values.amenities).toEqual(["wc"]);

      panel.openCreate();
      panel.form.amenities.push("video");

      expect(blank.amenities).toEqual([]);
    });

    it("scrolls to the form section once the panel is on screen", () => {
      const scrollIntoView = vi.fn();
      const getElementById = vi.fn(() => ({ scrollIntoView }));
      vi.stubGlobal("document", { getElementById });
      const panel = makePanel();

      panel.openEdit(savedRecord, "driver-form-address");

      expect(getElementById).toHaveBeenCalledWith("driver-form-address");
      expect(scrollIntoView).toHaveBeenCalledWith({ block: "start" });
    });

    it("does not look for a section when none is given", () => {
      const getElementById = vi.fn();
      vi.stubGlobal("document", { getElementById });
      const panel = makePanel();

      panel.openEdit(savedRecord);

      expect(getElementById).not.toHaveBeenCalled();
    });
  });

  describe("openDetails", () => {
    it("opens the panel in details mode with the record", () => {
      const panel = makePanel();

      panel.openDetails(savedRecord);

      expect(panel.panelOpen).toBe(true);
      expect(panel.mode).toBe("details");
      expect(panel.editing).toEqual(savedRecord);
    });
  });

  describe("closePanel", () => {
    it("closes the panel", () => {
      const panel = makePanel();
      panel.openCreate();

      panel.closePanel();

      expect(panel.panelOpen).toBe(false);
    });
  });

  describe("deleting", () => {
    it("keeps the record waiting for confirmation until it is cancelled", () => {
      const panel = makePanel();

      panel.askDelete(savedRecord);
      expect(panel.deleting).toEqual(savedRecord);

      panel.cancelDelete();
      expect(panel.deleting).toBeNull();
    });
  });

  describe("escape", () => {
    it("closes only the delete confirmation when it is open over the panel", () => {
      const panel = makePanel();
      panel.openEdit(savedRecord);
      panel.askDelete(savedRecord);

      panel.escape();

      expect(panel.deleting).toBeNull();
      expect(panel.panelOpen).toBe(true);
    });

    it("closes the panel when there is no delete confirmation", () => {
      const panel = makePanel();
      panel.openEdit(savedRecord);

      panel.escape();

      expect(panel.panelOpen).toBe(false);
    });
  });
});
