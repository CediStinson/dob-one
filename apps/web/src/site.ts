/**
 * Zentrale Launch-Schalter und Seitenliste. Wird von den Astro-Seiten (Meta-Tags) und vom
 * Worker (robots.txt, sitemap.xml) gelesen. Ablauf zum Start: docs/06-launch.md.
 */

/** Vor dem Start (Domain B2, Rechtstexte B4) bleibt die ganze Seite noindex. */
export const PRELAUNCH = true;

/**
 * Endgültige Adresse ohne Schrägstrich am Ende, z. B. "https://kenntlich.eu". Solange null,
 * gibt es keine canonical-/og:url-Angaben und die Sitemap nutzt die aufgerufene Adresse.
 */
export const SITE_ORIGIN: string | null = null;

export interface SitePage {
  /** Pfad mit Schrägstrich am Ende (Astro build.format "directory"). */
  path: string;
  /** Wann sich der Inhalt zuletzt nennenswert geändert hat (JJJJ-MM-TT). */
  lastmod: string;
  /** Gleiche Seite in der anderen Sprache (hreflang, Sprachumschalter). */
  alt?: string;
}

/** Alle Seiten, die in die Sitemap gehören. Seiten mit noindex gehören nicht hinein (Test prüft das). */
export const SITE_PAGES: readonly SitePage[] = [
  { path: "/", lastmod: "2026-12-07", alt: "/en/" },
  {
    path: "/tools/ki-label-generator/",
    lastmod: "2026-12-07",
    alt: "/en/tools/ai-label-generator/",
  },
  {
    path: "/tools/bild-in-webp-umwandeln/",
    lastmod: "2026-12-07",
    alt: "/en/tools/convert-image-to-webp/",
  },
  { path: "/klarbild/", lastmod: "2026-12-07", alt: "/en/klarbild/" },
  { path: "/impressum/", lastmod: "2026-11-27" },
  { path: "/datenschutz/", lastmod: "2026-12-06" },
  { path: "/en/", lastmod: "2026-12-07", alt: "/" },
  {
    path: "/en/tools/ai-label-generator/",
    lastmod: "2026-12-07",
    alt: "/tools/ki-label-generator/",
  },
  {
    path: "/en/tools/convert-image-to-webp/",
    lastmod: "2026-12-07",
    alt: "/tools/bild-in-webp-umwandeln/",
  },
  { path: "/en/klarbild/", lastmod: "2026-12-07", alt: "/klarbild/" },
];

/** Gegenstück in der anderen Sprache, sonst null (z. B. Impressum gibt es nur auf Deutsch). */
export function altPath(path: string): string | null {
  return SITE_PAGES.find((p) => p.path === path)?.alt ?? null;
}

/** Absolute URL für einen Pfad, oder null solange die Domain offen ist. */
export function canonicalUrl(path: string): string | null {
  return SITE_ORIGIN ? SITE_ORIGIN + path : null;
}
