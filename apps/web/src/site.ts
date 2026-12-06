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
}

/** Alle Seiten, die in die Sitemap gehören. Seiten mit noindex gehören nicht hinein (Test prüft das). */
export const SITE_PAGES: readonly SitePage[] = [
  { path: "/", lastmod: "2026-12-03" },
  { path: "/tools/ki-label-generator/", lastmod: "2026-12-05" },
  { path: "/tools/bild-in-webp-umwandeln/", lastmod: "2026-12-05" },
  { path: "/klarbild/", lastmod: "2026-12-03" },
  { path: "/impressum/", lastmod: "2026-11-27" },
  { path: "/datenschutz/", lastmod: "2026-12-06" },
];

/** Absolute URL für einen Pfad, oder null solange die Domain offen ist. */
export function canonicalUrl(path: string): string | null {
  return SITE_ORIGIN ? SITE_ORIGIN + path : null;
}
