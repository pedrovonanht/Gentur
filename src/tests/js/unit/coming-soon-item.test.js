import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import comingSoonItem from "../../../resources/js/coming-soon-item.js";

// O Alpine entrega $refs e $nextTick ao objeto do item; aqui são simulados para checar o foco
function makeItem() {
  const item = comingSoonItem();

  item.$refs = {
    trigger: { focus: vi.fn() },
    dismissButton: { focus: vi.fn() },
  };
  item.$nextTick = (callback) => callback();

  return item;
}

describe("comingSoonItem", () => {
  it("starts closed", () => {
    const item = makeItem();

    expect(item.open).toBe(false);
    expect(item.raised).toBe(false);
  });

  describe("toggle", () => {
    it("opens the popup and moves the focus to the dismiss button", () => {
      const item = makeItem();

      item.toggle();

      expect(item.open).toBe(true);
      expect(item.$refs.dismissButton.focus).toHaveBeenCalledTimes(1);
    });

    it("closes the popup when it is already open", () => {
      const item = makeItem();
      item.toggle();

      item.toggle();

      expect(item.open).toBe(false);
    });
  });

  describe("close", () => {
    it("gives the focus back to the menu item", () => {
      const item = makeItem();
      item.toggle();

      item.close();

      expect(item.$refs.trigger.focus).toHaveBeenCalledTimes(1);
    });
  });

  // O item precisa ficar acima dos outros do menu até o fundo escurecido terminar de sumir, senão o fundo pisca por cima deles
  describe("raised", () => {
    beforeEach(() => {
      vi.useFakeTimers();
    });

    afterEach(() => {
      vi.useRealTimers();
    });

    it("rises when the popup opens", () => {
      const item = makeItem();

      item.toggle();

      expect(item.raised).toBe(true);
    });

    it("stays raised after closing, until the backdrop has faded out", () => {
      const item = makeItem();
      item.toggle();

      item.close();

      expect(item.open).toBe(false);
      expect(item.raised).toBe(true);

      vi.advanceTimersByTime(200);

      expect(item.raised).toBe(false);
    });

    it("does not lower when reopened before the backdrop has faded out", () => {
      const item = makeItem();
      item.toggle();
      item.close();

      item.toggle();
      vi.advanceTimersByTime(200);

      expect(item.open).toBe(true);
      expect(item.raised).toBe(true);
    });
  });
});
