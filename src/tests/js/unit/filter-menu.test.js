import { describe, expect, it } from "vitest";
import filterMenu from "../../../resources/js/filter-menu.js";

// O Alpine entrega $refs ao objeto do menu; aqui o formulário é uma lista de campos que sabe filtrar pelo tipo
function makeMenu(fields) {
  const menu = filterMenu({});

  menu.$refs = {
    form: {
      querySelectorAll: (selector) =>
        fields.filter((field) => selector === `input[type=${field.type}]`),
    },
  };

  return menu;
}

function submittedData(fields) {
  const formData = new FormData();

  fields.forEach((field) => formData.append(field.name, field.value));

  return formData;
}

describe("filterMenu", () => {
  describe("removeEmptyChoices", () => {
    it("drops the checked 'Todos' option, which has an empty value", () => {
      const fields = [
        { type: "radio", name: "status", value: "", checked: true },
        { type: "radio", name: "vehicle_type", value: "van", checked: true },
      ];
      const formData = submittedData(fields);

      makeMenu(fields).removeEmptyChoices({ formData });

      expect(formData.has("status")).toBe(false);
      expect(formData.get("vehicle_type")).toBe("van");
    });

    it("drops a date field left blank and keeps the one that was filled", () => {
      const fields = [
        { type: "date", name: "departure_from", value: "2027-03-30" },
        { type: "date", name: "departure_until", value: "" },
      ];
      const formData = submittedData(fields);

      makeMenu(fields).removeEmptyChoices({ formData });

      expect(formData.get("departure_from")).toBe("2027-03-30");
      expect(formData.has("departure_until")).toBe(false);
    });
  });
});
