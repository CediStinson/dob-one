import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { describe, expect, it } from "vitest";
import { EUR_LEX_AI_ACT, LABEL_FAQ, WEBP_FAQ, type FaqItem } from "../src/lib/faq.ts";
import { SITE_PAGES } from "../src/site.ts";

const ALL: [string, readonly FaqItem[]][] = [
  ["Label-Generator", LABEL_FAQ],
  ["WebP-Tool", WEBP_FAQ],
];
const text = (i: FaqItem) => [i.q, ...i.a, i.link?.text ?? ""].join(" ");
const page = (p: string) =>
  readFileSync(fileURLToPath(new URL(`../src/pages/${p}/index.astro`, import.meta.url)), "utf8");

describe.each(ALL)("FAQ %s (T28)", (_name, items) => {
  it("hat genug Fragen, jede eindeutig und mit Fragezeichen", () => {
    expect(items.length).toBeGreaterThanOrEqual(5);
    const qs = items.map((i) => i.q);
    expect(new Set(qs).size).toBe(qs.length);
    for (const q of qs) expect(q).toMatch(/\?$/);
  });

  it("Antworten sind nicht leer und nicht zu lang", () => {
    for (const i of items) {
      expect(i.a.length).toBeGreaterThan(0);
      for (const p of i.a) expect(p.length).toBeGreaterThan(20);
      expect(i.a.join(" ").length).toBeLessThan(700);
    }
  });

  it("hält die Copy-Regeln ein", () => {
    for (const i of items) {
      const t = text(i);
      expect(t, i.q).not.toMatch(/[–—]/); // keine Gedankenstriche
      expect(t, i.q).not.toMatch(/rechtssicher|garantiert|zertifiziert|abmahnsicher/i);
      expect(t, i.q).not.toMatch(/Dobson Studio/i);
      expect(t, i.q).not.toMatch(/[<>]/); // reiner Text
      expect(t, i.q).not.toMatch(/\b(du|dein|dich)\b/i); // Sie-Form
    }
  });

  it("Links nur auf eigene Seiten aus der Sitemap oder EUR-Lex", () => {
    const own = new Set(SITE_PAGES.map((p) => p.path));
    for (const i of items) {
      if (!i.link) continue;
      expect(i.link.href === EUR_LEX_AI_ACT || own.has(i.link.href), i.link.href).toBe(true);
    }
  });
});

describe("FAQ eingebunden (T28)", () => {
  it("Label-Generator und WebP-Tool rendern ihre FAQ", () => {
    expect(page("tools/ki-label-generator")).toContain("<Faq items={LABEL_FAQ} />");
    expect(page("tools/bild-in-webp-umwandeln")).toContain("<Faq items={WEBP_FAQ} />");
  });

  it("Rechtsfrage verweist auf keine Rechtsberatung", () => {
    const legal = LABEL_FAQ.find((i) => /kennzeichnen\?$/.test(i.q));
    expect(legal?.a.join(" ")).toMatch(/ersetzt aber keine Rechtsberatung/);
  });
});
