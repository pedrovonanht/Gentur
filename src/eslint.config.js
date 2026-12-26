import js from "@eslint/js";
import globals from "globals";
import prettier from "eslint-config-prettier/flat";

export default [
  { ignores: ["vendor/**", "node_modules/**", "public/**", "storage/**", "bootstrap/cache/**"] },
  js.configs.recommended,
  {
    files: ["resources/js/**/*.js", "tests/js/**/*.js"],
    languageOptions: {
      ecmaVersion: "latest",
      sourceType: "module",
      globals: { ...globals.browser },
    },
  },
  {
    files: ["vite.config.js", "vitest.config.js", "eslint.config.js"],
    languageOptions: { globals: { ...globals.node } },
  },
  // Sempre por último: desliga regras de estilo que conflitam com o Prettier.
  prettier,
];
