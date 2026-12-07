import { readdirSync, readFileSync, statSync } from "node:fs";
import { join } from "node:path";
import { describe, expect, it } from "vitest";
import {
  EUR_LEX_AI_ACT_EN,
  LABEL_FAQ,
  LABEL_FAQ_EN,
  WEBP_FAQ,
  WEBP_FAQ_EN,
} from "../src/lib/faq.ts";
import { CHROME, langOfPath } from "../src/lib/i18n.ts";
import { computeBadge, labeledFileName, TEXT_TEMPLATES } from "../src/lib/label/layout.ts";
import { describe as describeVerdict } from "../src/lib/label/verdict.ts";
import { LABEL_TEXTS, WEBP_TEXTS } from "../src/lib/tool-texts.ts";
import { describeSavings, formatBytes } from "../src/lib/webp/convert.ts";
import { SITE_PAGES, altPath } from "../src/site.ts";

const enDir = join(__dirname, "../src/pages/en");
function files(dir: string): string[] {
  return readdirSync(dir).flatMap((n) => {
    const f = join(dir, n);
    return statSync(f).isDirectory() ? files(f) : n.endsWith(".astro") ? [f] : [];
  });
}
/** Sichtbarer Text grob: ohne Frontmatter-Imports, ohne Tags. */
const visible = (src: string) =>
  src
    .replace(/^import .*$/gm, "")
    .replace(/<[^>]+>/g, " ")
    .replace(/\s+/g, " ");
const measure = (t: string, _w: number, size: number) => t.length * size * 0.6;

describe("Seitenpaare Deutsch/Englisch (T30)", () => {
  it("jede englische Seite hat ein deutsches Gegenstück und umgekehrt", () => {
    const paths = new Set(SITE_PAGES.map((p) => p.path));
    for (const p of SITE_PAGES) {
      if (!p.alt) continue;
      expect(paths.has(p.alt), p.alt).toBe(true);
      expect(altPath(p.alt), p.alt).toBe(p.path);
      expect(langOfPath(p.path)).not.toBe(langOfPath(p.alt));
    }
    const en = SITE_PAGES.filter((p) => langOfPath(p.path) === "en");
    expect(en.length).toBe(4);
    for (const p of en) expect(p.alt, p.path).toBeTruthy();
  });

  it("Rechtstexte gibt es nur auf Deutsch, ohne Sprachumschalter", () => {
    expect(altPath("/impressum/")).toBeNull();
    expect(altPath("/datenschutz/")).toBeNull();
  });

  it("Sprache aus dem Pfad", () => {
    expect(langOfPath("/en/")).toBe("en");
    expect(langOfPath("/en/klarbild/")).toBe("en");
    expect(langOfPath("/")).toBe("de");
    expect(langOfPath("/entwurf/")).toBe("de");
  });

  it("Navigation zeigt in jeder Sprache auf Seiten der gleichen Sprache", () => {
    for (const lang of ["de", "en"] as const) {
      const t = CHROME[lang];
      for (const href of [t.home, t.labelGeneratorHref, t.webpHref, t.pluginHref]) {
        expect(langOfPath(href), href).toBe(lang);
        expect(
          SITE_PAGES.some((p) => p.path === href),
          href,
        ).toBe(true);
      }
    }
  });
});

describe("Englische Seiten (T30)", () => {
  const pages = files(enDir);

  it.each(pages.map((f) => [f.slice(enDir.length), f]))("%s hält die Copy-Regeln ein", (_n, f) => {
    const text = visible(readFileSync(f, "utf8"));
    expect(text).not.toMatch(/[äöüÄÖÜß]/); // nichts Deutsches übrig geblieben
    expect(text).not.toMatch(/[–—]/);
    expect(text).not.toMatch(/guaranteed|legally compliant|certified|100 ?% safe/i);
    expect(text).not.toMatch(/Dobson Studio/i);
  });

  it("verlinken nur englische Seiten (außer Rechtstexten) und EUR-Lex auf Englisch", () => {
    for (const f of pages) {
      const src = readFileSync(f, "utf8");
      for (const [, href] of src.matchAll(/href="([^"]+)"/g)) {
        if (href!.startsWith("http")) {
          expect(href, f).toContain("/EN/");
          continue;
        }
        if (href!.startsWith("#") || href!.startsWith("mailto:")) continue;
        if (href === "/impressum/" || href === "/datenschutz/") continue;
        expect(langOfPath(href!), `${f}: ${href}`).toBe("en");
      }
    }
  });
});

describe("Englische FAQ (T30)", () => {
  it.each([
    ["Label", LABEL_FAQ, LABEL_FAQ_EN],
    ["WebP", WEBP_FAQ, WEBP_FAQ_EN],
  ] as const)("%s: gleich viele Fragen, Regeln eingehalten", (_n, de, en) => {
    expect(en.length).toBe(de.length);
    const own = new Set(SITE_PAGES.map((p) => p.path));
    for (const i of en) {
      const t = [i.q, ...i.a, i.link?.text ?? ""].join(" ");
      expect(i.q).toMatch(/\?$/);
      expect(t, i.q).not.toMatch(/[–—<>äöüß]/);
      expect(t, i.q).not.toMatch(/guaranteed|legally compliant|certified/i);
      if (i.link) {
        expect(i.link.href === EUR_LEX_AI_ACT_EN || own.has(i.link.href), i.link.href).toBe(true);
        if (i.link.href.startsWith("/")) expect(langOfPath(i.link.href)).toBe("en");
      }
    }
    expect(
      en.some((i) => /does not replace legal advice/.test(i.a.join(" "))) || _n === "WebP",
    ).toBe(true);
  });
});

describe("Label und Tool-Texte auf Englisch (T30)", () => {
  it("Badge lautet AI/GENERATED, ohne Sprache wie bisher KI", () => {
    const opts = { variant: "gen", sizePct: 8, position: "bottom-right" } as const;
    expect(computeBadge(1000, 800, opts, measure)).toMatchObject({
      badge: "KI",
      extra: "GENERIERT",
    });
    expect(computeBadge(1000, 800, { ...opts, lang: "en" }, measure)).toMatchObject({
      badge: "AI",
      extra: "GENERATED",
    });
    expect(computeBadge(1000, 800, { ...opts, variant: "mod", lang: "en" }, measure).extra).toBe(
      "MODIFIED",
    );
    expect(TEXT_TEMPLATES.en).toMatch(/AI/);
  });

  it("Dateinamen, Größen und Ersparnis", () => {
    expect(labeledFileName("foto.jpg", "jpg", "en")).toBe("foto-ai-label.jpg");
    expect(labeledFileName("foto.jpg", "jpg")).toBe("foto-ki-label.jpg");
    expect(formatBytes(1.5 * 1024 * 1024, "en")).toBe("1.5 MB");
    expect(formatBytes(1.5 * 1024 * 1024)).toBe("1,5 MB");
    expect(describeSavings(1000, 600, "en")).toBe("40 % smaller");
    expect(describeSavings(1000, 1000, "en")).toBe("same size");
  });

  it("Metadaten-Einschätzung auf Englisch", () => {
    const v = describeVerdict({ verdict: "ai", generator: "Midjourney" }, "en");
    expect(v.title).toBe("AI notice in the metadata");
    expect(v.detail).toMatch(/Detected: Midjourney\.$/);
    expect(describeVerdict({ verdict: "none" }).title).toMatch(/Keine/);
  });

  it("Tool-Texte haben in beiden Sprachen die gleichen Schlüssel", () => {
    for (const set of [LABEL_TEXTS, WEBP_TEXTS]) {
      expect(Object.keys(set.en).sort()).toEqual(Object.keys(set.de).sort());
      for (const v of Object.values(set.en)) {
        const s = typeof v === "function" ? (v as (x: never) => string)("x" as never) : v;
        expect(s).not.toMatch(/[äöüß–—]/);
      }
    }
  });
});
