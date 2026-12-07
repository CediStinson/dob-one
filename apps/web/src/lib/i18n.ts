/**
 * Zweisprachige Website (T30): Deutsch unter /, Englisch unter /en/.
 * Seitenpaare stehen in site.ts (SITE_PAGES[].alt).
 */
export type Lang = "de" | "en";

export const LANGS: readonly Lang[] = ["de", "en"];

/** Sprache aus dem Pfad: alles unter /en/ ist Englisch. */
export function langOfPath(path: string): Lang {
  return path === "/en" || path.startsWith("/en/") ? "en" : "de";
}

/** Sprache der aktuellen Seite im Browser (aus <html lang>). */
export function pageLang(): Lang {
  return document.documentElement.lang === "en" ? "en" : "de";
}

/** Texte des gemeinsamen Rahmens (Kopf, Fuß, Meta). */
export const CHROME = {
  de: {
    htmlLang: "de",
    ogLocale: "de_DE",
    home: "/",
    howItWorks: "So funktioniert es",
    contact: "Kontakt",
    labelGenerator: "Label-Generator",
    labelGeneratorHref: "/tools/ki-label-generator/",
    webp: "PNG/JPG in WebP",
    webpHref: "/tools/bild-in-webp-umwandeln/",
    plugin: "WordPress-Plugin",
    pluginHref: "/klarbild/",
    imprint: "Impressum",
    privacy: "Datenschutz",
    byline: "Ein Produkt von dobsonstudio",
    madeIn: "Entwickelt in Rottweil, Deutschland. Ohne Cookies, ohne Tracking von Personen.",
    switchLabel: "English",
    switchShort: "EN",
  },
  en: {
    htmlLang: "en",
    ogLocale: "en_GB",
    home: "/en/",
    howItWorks: "How it works",
    contact: "Contact",
    labelGenerator: "Label generator",
    labelGeneratorHref: "/en/tools/ai-label-generator/",
    webp: "PNG/JPG to WebP",
    webpHref: "/en/tools/convert-image-to-webp/",
    plugin: "WordPress plugin",
    pluginHref: "/en/klarbild/",
    imprint: "Legal notice (German)",
    privacy: "Privacy policy (German)",
    byline: "A product by dobsonstudio",
    madeIn: "Developed in Rottweil, Germany. No cookies, no tracking of individuals.",
    switchLabel: "Deutsch",
    switchShort: "DE",
  },
} as const;
