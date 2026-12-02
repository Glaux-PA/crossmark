import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";
import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";

const root = path.dirname(fileURLToPath(import.meta.url));

function updateTypeKeys() {
  const po = fs.readFileSync(path.join(root, "locale/en/locale.po"), "utf8");
  return [
    ...po.matchAll(
      /^msgid "(plugins\.generic\.crossmark\.updates\.type\.\w+)"/gm,
    ),
  ].map((match) => match[1]);
}

function extractLocaleKeys() {
  const keys = new Set(updateTypeKeys());
  const regex = /(?:^|\W)t\(\s*['"`]([a-zA-Z0-9_.]+)['"`]/g;

  return {
    name: "crossmark-extract-locale-keys",
    transform(code, id) {
      if (!id.includes("node_modules") && /\.(vue|js)$/.test(id)) {
        for (const match of code.matchAll(regex)) {
          keys.add(match[1]);
        }
      }
      return null;
    },
    buildEnd() {
      const file = path.join(root, "registry", "uiLocaleKeysBackend.json");
      fs.mkdirSync(path.dirname(file), { recursive: true });
      fs.writeFileSync(file, `${JSON.stringify([...keys].sort(), null, 2)}\n`);
    },
  };
}

export default defineConfig({
  plugins: [extractLocaleKeys(), vue()],
  build: {
    target: "es2020",
    lib: {
      entry: path.join(root, "resources/js/main.js"),
      name: "CrossmarkPlugin",
      fileName: () => "build.iife.js",
      formats: ["iife"],
    },
    outDir: path.join(root, "public/build"),
    emptyOutDir: true,
    cssCodeSplit: false,
    rollupOptions: {
      external: ["vue"],
      output: {
        globals: { vue: "pkp.modules.vue" },
        assetFileNames: "build.[ext]",
      },
    },
  },
});
