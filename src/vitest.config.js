import { defineConfig } from "vitest/config";

// Os testes unitários não usam os plugins do Laravel e do Tailwind; o do Laravel recusa rodar no CI
export default defineConfig({
  test: {
    include: ["tests/js/unit/**/*.test.js"],
    environment: "node",
  },
});
