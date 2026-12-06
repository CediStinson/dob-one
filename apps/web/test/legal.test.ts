import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { describe, expect, it } from "vitest";
import { EVENTS } from "../../scanner/src/stats/input.ts";
import { SITE_PAGES } from "../src/site.ts";

const read = (p: string) =>
  readFileSync(fileURLToPath(new URL(`../src/pages/${p}`, import.meta.url)), "utf8");
const datenschutz = read("datenschutz.astro");
const impressum = read("impressum.astro");
/** Sichtbarer Text grob ohne Frontmatter und Tags, Zeilenumbrüche zu Leerzeichen. */
const visible = (src: string) =>
  src
    .replace(/^---[\s\S]*?---/, "")
    .replace(/<[^>]+>/g, " ")
    .replace(/\s+/g, " ");

describe("Datenschutzerklärung (T29, Entwurf für B4)", () => {
  const text = visible(datenschutz);

  it("hat die Pflichtangaben nach Art. 13 DSGVO", () => {
    for (const must of [
      "Verantwortlicher",
      "Cloudflare, Inc.",
      "Art. 6 Abs. 1 lit. f DSGVO",
      "Art. 28 DSGVO",
      "Data Privacy Framework",
      "Art. 15 DSGVO",
      "Art. 21",
      "Art. 77 DSGVO",
      "Baden-Württemberg",
    ]) {
      expect(text, must).toContain(must);
    }
  });

  it("nennt jedes gezählte Ereignis (Statistik T19)", () => {
    const labels: Record<(typeof EVENTS)[number], string> = {
      label_export: "Bild mit Label exportiert",
      webp_export: "Bild in WebP umgewandelt",
      contact_click: "Klick auf die Kontakt-Adresse",
    };
    for (const e of EVENTS) expect(text, e).toContain(labels[e]);
  });

  it("verschweigt die kurze IP-Verarbeitung beim Rate-Limit nicht", () => {
    expect(text).toMatch(/IP-Adresse liegt dafür nur kurz im Arbeitsspeicher/);
  });

  it("hat ein Stand-Datum, das zur Sitemap passt", () => {
    const m = datenschutz.match(/const STAND = "(\d{2})\.(\d{2})\.(\d{4})"/);
    expect(m).not.toBeNull();
    const iso = `${m![3]}-${m![2]}-${m![1]}`;
    expect(SITE_PAGES.find((p) => p.path === "/datenschutz/")?.lastmod).toBe(iso);
  });
});

describe.each([
  ["Datenschutz", datenschutz],
  ["Impressum", impressum],
])("%s hält die Copy-Regeln ein (T29)", (_name, src) => {
  const text = visible(src);

  it("keine Gedankenstriche, keine Versprechen, richtige Schreibweise", () => {
    expect(text).not.toMatch(/[–—]/);
    expect(text).not.toMatch(/rechtssicher|garantiert|zertifiziert durch|abmahnsicher/i);
    expect(text).not.toMatch(/Dobson Studio/i);
    expect(text).toContain("dobsonstudio");
  });

  it("keine abgeschaltete OS-Plattform und kein TMG mehr", () => {
    expect(text).not.toMatch(/ec\.europa\.eu\/consumers\/odr|\bTMG\b/);
  });

  it("bleibt als Entwurf markiert, bis Benjamin freigibt (B4)", () => {
    expect(text).toMatch(/Entwurf/);
  });
});
