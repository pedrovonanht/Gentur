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

  describe("choose", () => {
    // Um grupo sem "Todos" (ex.: o ano das estatísticas) não tem radio de valor vazio
    function makeMenuWithoutAllOption() {
      const menu = filterMenu({ year: "2027" });

      menu.$refs = { form: { querySelector: () => null } };

      return menu;
    }

    it("keeps the year when the chosen year is clicked again, because there is no 'Todos' to go back to", () => {
      const menu = makeMenuWithoutAllOption();

      menu.choose({ target: { name: "year", value: "2027" } });

      expect(menu.chosen.year).toBe("2027");
    });

    it("chooses another year", () => {
      const menu = makeMenuWithoutAllOption();

      menu.choose({ target: { name: "year", value: "2026" } });

      expect(menu.chosen.year).toBe("2026");
    });
  });
});
