import axios from "axios";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import notificationBell from "../../../resources/js/notification-bell.js";

vi.mock("axios", () => ({ default: { patch: vi.fn() } }));

const markAsReadUrl = "/notifications/read";

beforeEach(() => {
  axios.patch.mockResolvedValue({ status: 204 });
});

afterEach(() => {
  vi.clearAllMocks();
});

describe("notificationBell", () => {
  it("starts closed, showing the number only when there are new notifications", () => {
    const withNew = notificationBell(markAsReadUrl, 3);
    const withoutNew = notificationBell(markAsReadUrl, 0);

    expect(withNew.open).toBe(false);
    expect(withNew.hasUnseen).toBe(true);
    expect(withNew.badgeText).toBe("3");
    expect(withoutNew.hasUnseen).toBe(false);
  });

  it("shows '9+' when there are more than nine new notifications", () => {
    const nineNew = notificationBell(markAsReadUrl, 9);
    const tenNew = notificationBell(markAsReadUrl, 10);

    expect(nineNew.badgeText).toBe("9");
    expect(tenNew.badgeText).toBe("9+");
  });

  describe("toggle", () => {
    it("opens the panel and marks the notifications as read", async () => {
      const bell = notificationBell(markAsReadUrl, 2);

      await bell.toggle();

      expect(bell.open).toBe(true);
      expect(axios.patch).toHaveBeenCalledWith(markAsReadUrl);
      expect(bell.hasUnseen).toBe(false);
      expect(bell.unseenCount).toBe(0);
    });

    it("asks the server only on the first opening", async () => {
      const bell = notificationBell(markAsReadUrl, 2);

      await bell.toggle();
      await bell.toggle();
      await bell.toggle();

      expect(axios.patch).toHaveBeenCalledTimes(1);
    });

    it("does not ask the server when there is nothing new", async () => {
      const bell = notificationBell(markAsReadUrl, 0);

      await bell.toggle();

      expect(bell.open).toBe(true);
      expect(axios.patch).not.toHaveBeenCalled();
    });

    it("brings the number back when the server fails, to try again on the next opening", async () => {
      axios.patch.mockRejectedValueOnce(new Error("offline"));
      const bell = notificationBell(markAsReadUrl, 2);

      await bell.toggle();

      expect(bell.unseenCount).toBe(2);

      await bell.toggle();
      await bell.toggle();

      expect(axios.patch).toHaveBeenCalledTimes(2);
      expect(bell.hasUnseen).toBe(false);
    });
  });

  describe("close", () => {
    it("closes the panel", async () => {
      const bell = notificationBell(markAsReadUrl, 0);
      await bell.toggle();

      bell.close();

      expect(bell.open).toBe(false);
    });
  });

  // O sino precisa ficar acima da página até o fundo escurecido terminar de sumir, senão o fundo pisca por cima dele
  describe("raised", () => {
    beforeEach(() => {
      vi.useFakeTimers();
    });

    afterEach(() => {
      vi.useRealTimers();
    });

    it("rises when the panel opens", async () => {
      const bell = notificationBell(markAsReadUrl, 0);

      await bell.toggle();

      expect(bell.raised).toBe(true);
    });

    it("stays raised after closing, until the backdrop has faded out", async () => {
      const bell = notificationBell(markAsReadUrl, 0);
      await bell.toggle();

      bell.close();

      expect(bell.open).toBe(false);
      expect(bell.raised).toBe(true);

      vi.advanceTimersByTime(200);

      expect(bell.raised).toBe(false);
    });

    it("does not lower when reopened before the backdrop has faded out", async () => {
      const bell = notificationBell(markAsReadUrl, 0);
      await bell.toggle();
      bell.close();

      await bell.toggle();
      vi.advanceTimersByTime(200);

      expect(bell.open).toBe(true);
      expect(bell.raised).toBe(true);
    });
  });
});
