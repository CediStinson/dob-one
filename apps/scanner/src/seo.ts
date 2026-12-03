import { SITE_ORIGIN, SITE_PAGES, type SitePage } from "../../web/src/site.ts";

/** Adresse für Sitemap-Einträge: feste Domain, sonst die aufgerufene (z. B. workers.dev). */
export function siteOrigin(requestUrl: string, fixed: string | null = SITE_ORIGIN): string {
  return fixed ?? new URL(requestUrl).origin;
}

/** robots.txt: alles crawlbar (noindex muss gelesen werden können), nur API und Statistik nicht. */
export function robotsTxt(origin: string): string {
  return [
    "User-agent: *",
    "Disallow: /api/",
    "Disallow: /stats",
    "",
    `Sitemap: ${origin}/sitemap.xml`,
    "",
  ].join("\n");
}

const xmlEscape = (s: string): string => s.replace(/[<>&'"]/g, (ch) => `&#${ch.charCodeAt(0)};`);

export function sitemapXml(origin: string, pages: readonly SitePage[] = SITE_PAGES): string {
  const urls = pages.map(
    (p) =>
      `  <url><loc>${xmlEscape(origin + p.path)}</loc><lastmod>${xmlEscape(p.lastmod)}</lastmod></url>`,
  );
  return [
    '<?xml version="1.0" encoding="UTF-8"?>',
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
    ...urls,
    "</urlset>",
    "",
  ].join("\n");
}
