import { describe, expect, it } from "vitest";
import { app } from "../src/app.ts";
import { robotsTxt, siteOrigin, sitemapXml } from "../src/seo.ts";
import { SITE_PAGES } from "../../web/src/site.ts";

describe("robots.txt und sitemap.xml (T25)", () => {
  it("nimmt die aufgerufene Adresse, solange keine Domain feststeht", () => {
    expect(siteOrigin("https://dob-one.x.workers.dev/robots.txt", null)).toBe(
      "https://dob-one.x.workers.dev",
    );
    expect(siteOrigin("https://dob-one.x.workers.dev/robots.txt", "https://kenntlich.eu")).toBe(
      "https://kenntlich.eu",
    );
  });

  it("robots.txt sperrt nur API und Statistik und nennt die Sitemap", () => {
    const txt = robotsTxt("https://example.org");
    expect(txt).toContain("User-agent: *");
    expect(txt).toContain("Disallow: /api/");
    expect(txt).toContain("Disallow: /stats");
    expect(txt).not.toMatch(/^Disallow: \/$/m);
    expect(txt).toContain("Sitemap: https://example.org/sitemap.xml");
  });

  it("sitemap.xml listet alle Seiten absolut und escaped", () => {
    const xml = sitemapXml("https://example.org");
    for (const p of SITE_PAGES) expect(xml).toContain(`<loc>https://example.org${p.path}</loc>`);
    expect(xml.match(/<url>/g)).toHaveLength(SITE_PAGES.length);
    expect(sitemapXml("https://a.org", [{ path: "/?a=1&b=<2>", lastmod: "2026-12-03" }])).toContain(
      "<loc>https://a.org/?a=1&#38;b=&#60;2&#62;</loc>",
    );
  });

  it("Worker liefert beide Dateien mit passendem Typ", async () => {
    const r = await app.request("https://dob-one.x.workers.dev/robots.txt");
    expect(r.status).toBe(200);
    expect(r.headers.get("content-type")).toMatch(/^text\/plain/);
    expect(await r.text()).toContain("Sitemap: https://dob-one.x.workers.dev/sitemap.xml");

    const s = await app.request("https://dob-one.x.workers.dev/sitemap.xml");
    expect(s.status).toBe(200);
    expect(s.headers.get("content-type")).toMatch(/^application\/xml/);
    expect(await s.text()).toContain("<loc>https://dob-one.x.workers.dev/</loc>");
  });
});
