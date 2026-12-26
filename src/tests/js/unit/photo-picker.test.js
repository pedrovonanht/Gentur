import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import photoPicker from "../../../resources/js/photo-picker.js";

// O Alpine entrega $watch e $refs ao objeto; aqui são dublês
function makePicker() {
  const picker = photoPicker();

  picker.$watch = vi.fn();
  picker.$refs = { photoInput: { value: "" } };

  return picker;
}

function chooseEvent(...files) {
  return { target: { files } };
}

beforeEach(() => {
  let blobCount = 0;

  vi.spyOn(URL, "createObjectURL").mockImplementation(
    () => `blob:preview-${++blobCount}`,
  );
  vi.spyOn(URL, "revokeObjectURL").mockImplementation(() => {});
});

afterEach(() => {
  vi.restoreAllMocks();
});

describe("photoPicker", () => {
  it("starts with no photo chosen", () => {
    const picker = makePicker();

    expect(picker.previewUrl).toBeNull();
    expect(picker.hasPreview).toBe(false);
  });

  describe("choose", () => {
    it("shows a preview of the chosen photo", () => {
      const picker = makePicker();

      picker.choose(chooseEvent({ name: "maria.jpg" }));

      expect(picker.previewUrl).toBe("blob:preview-1");
      expect(picker.hasPreview).toBe(true);
    });

    it("releases the previous preview when another photo is chosen", () => {
      const picker = makePicker();
      picker.choose(chooseEvent({ name: "maria.jpg" }));

      picker.choose(chooseEvent({ name: "joao.jpg" }));

      expect(URL.revokeObjectURL).toHaveBeenCalledWith("blob:preview-1");
      expect(picker.previewUrl).toBe("blob:preview-2");
    });

    it("drops the preview when the file dialog is closed without a file", () => {
      const picker = makePicker();
      picker.choose(chooseEvent({ name: "maria.jpg" }));

      picker.choose(chooseEvent());

      expect(picker.previewUrl).toBeNull();
      expect(picker.hasPreview).toBe(false);
    });
  });

  describe("clear", () => {
    it("drops the preview and empties the file field", () => {
      const picker = makePicker();
      picker.choose(chooseEvent({ name: "maria.jpg" }));
      picker.$refs.photoInput.value = "C:\\fakepath\\maria.jpg";

      picker.clear();

      expect(URL.revokeObjectURL).toHaveBeenCalledWith("blob:preview-1");
      expect(picker.previewUrl).toBeNull();
      expect(picker.$refs.photoInput.value).toBe("");
    });
  });

  describe("init", () => {
    it("clears the choice when the panel closes, changes mode or changes record", () => {
      const picker = makePicker();
      picker.choose(chooseEvent({ name: "maria.jpg" }));

      picker.init();

      const watchedProperties = picker.$watch.mock.calls.map(
        ([property]) => property,
      );
      expect(watchedProperties).toEqual(["panelOpen", "mode", "editing"]);

      for (const [, onChange] of picker.$watch.mock.calls) {
        picker.choose(chooseEvent({ name: "joao.jpg" }));
        expect(picker.hasPreview).toBe(true);

        onChange();

        expect(picker.hasPreview).toBe(false);
      }
    });
  });
});
