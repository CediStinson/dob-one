import { readdirSync, readFileSync, statSync } from "node:fs";
import { join, relative } from "node:path";
import { describe, expect, it } from "vitest";
import { PRELAUNCH, SITE_ORIGIN, SITE_PAGES, canonicalUrl } from "../src/site.ts";

const pagesDir = join(__dirname, "../src/pages");

function astroPages(dir: string): string[] {
  return readdirSync(dir).flatMap((name) => {
    const full = join(dir, name);
    if (statSync(full).isDirectory()) return astroPages(full);
    return name.endsWith(".astro") ? [full] : [];
  });
}

/** src/pages/tools/x/index.astro -> /tools/x/ */
function pathOf(file: string): string {
  const rel = relative(pagesDir, file)
    .replace(/\\/g, "/")
    .replace(/\.astro$/, "");
  const clean = rel === "index" ? "" : rel.replace(/\/index$/, "") + "/";
  return "/" + clean;
}

describe("Seitenliste für die Sitemap (T25)", () => {
  const files = astroPages(pagesDir);
  const isNoindex = (f: string) => /<Base[^>]*\bnoindex\b/s.test(readFileSync(f, "utf8"));
  const indexable = files.filter((f) => !isNoindex(f)).map(pathOf);

  it("enthält genau die indexierbaren Seiten", () => {
    expect([...SITE_PAGES.map((p) => p.path)].sort()).toEqual([...indexable].sort());
  });

  it("404 und geparkter Website-Check sind noindex", () => {
    const noindexed = files.filter(isNoindex).map(pathOf);
    expect(noindexed).toContain("/404/");
    expect(noindexed).toContain("/tools/ki-website-check/");
  });

  it("Pfade und Daten sind sauber", () => {
    for (const p of SITE_PAGES) {
      expect(p.path).toMatch(/^\/([a-z0-9-]+\/)*$/);
      expect(p.lastmod).toMatch(/^\d{4}-\d{2}-\d{2}$/);
    }
  });

  it("canonical nur mit fester https-Domain ohne Schrägstrich am Ende", () => {
    if (SITE_ORIGIN === null) {
      expect(canonicalUrl("/")).toBeNull();
    } else {
      expect(SITE_ORIGIN).toMatch(/^https:\/\/[a-z0-9.-]+$/);
      expect(canonicalUrl("/tools/")).toBe(SITE_ORIGIN + "/tools/");
    }
    // Start ohne Domain wäre ein Fehler: Seiten würden ohne canonical unter workers.dev indexiert.
    if (!PRELAUNCH) expect(SITE_ORIGIN).not.toBeNull();
  });
});
