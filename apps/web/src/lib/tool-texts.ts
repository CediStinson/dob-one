/**
 * Texte, die die Tool-Skripte zur Laufzeit setzen, auf Deutsch und Englisch (T30).
 * Reiner Text, wird nur per textContent gesetzt.
 */
import type { Lang } from "./i18n.ts";

export interface SkipTexts {
  tooMany: (max: number) => string;
  format: string;
  tooBig: string;
  broken: string;
  skipped: (list: string) => string;
  zipBusy: string;
  zipFailed: string;
}

const SKIP: Record<Lang, SkipTexts> = {
  de: {
    tooMany: (max) => `maximal ${max} Bilder`,
    format: "Format nicht unterstützt",
    tooBig: "größer als 40 MB",
    broken: "konnte nicht geöffnet werden",
    skipped: (list) => `Nicht übernommen: ${list}.`,
    zipBusy: "ZIP wird erstellt …",
    zipFailed: "Das ZIP konnte nicht erstellt werden. Bitte laden Sie die Bilder einzeln herunter.",
  },
  en: {
    tooMany: (max) => `maximum ${max} images`,
    format: "format not supported",
    tooBig: "larger than 40 MB",
    broken: "could not be opened",
    skipped: (list) => `Not added: ${list}.`,
    zipBusy: "Creating ZIP …",
    zipFailed: "The ZIP could not be created. Please download the images one by one.",
  },
};

export const LABEL_TEXTS = {
  de: {
    ...SKIP.de,
    black: "Schwarz",
    white: "Weiß",
    exportFailed: (name: string) => `${name} konnte nicht exportiert werden.`,
    unreadableTitle: "Metadaten nicht lesbar",
    unreadableDetail: "Die Datei konnte nicht ausgewertet werden.",
    previewAria: (name: string) => `Vorschau ${name} mit Label`,
    zipName: "ki-label-bilder.zip",
    decimal: ",",
  },
  en: {
    ...SKIP.en,
    black: "Black",
    white: "White",
    exportFailed: (name: string) => `${name} could not be exported.`,
    unreadableTitle: "Metadata not readable",
    unreadableDetail: "The file could not be analysed.",
    previewAria: (name: string) => `Preview of ${name} with label`,
    zipName: "ai-label-images.zip",
    decimal: ".",
  },
} as const;

export const WEBP_TEXTS = {
  de: {
    ...SKIP.de,
    notConverted: "Nicht umgewandelt",
    converting: "Wird umgewandelt …",
    markerKept: "KI-Hinweis (IPTC) übernommen",
    markerLost: "KI-Hinweis nicht übernommen",
    noWebp:
      "Ihr Browser kann keine WebP-Dateien erzeugen (z. B. ältere Safari-Versionen). Bitte nutzen Sie Chrome, Edge oder Firefox.",
    smaller: (p: number) => `${p} % kleiner`,
    larger: (p: number) => `${p} % größer`,
    total: (sizes: string, diff: string) => `Zusammen: ${sizes}, ${diff}`,
    zipName: "webp-bilder.zip",
  },
  en: {
    ...SKIP.en,
    notConverted: "Not converted",
    converting: "Converting …",
    markerKept: "AI notice (IPTC) kept",
    markerLost: "AI notice not kept",
    noWebp:
      "Your browser cannot create WebP files (for example older Safari versions). Please use Chrome, Edge or Firefox.",
    smaller: (p: number) => `${p} % smaller`,
    larger: (p: number) => `${p} % larger`,
    total: (sizes: string, diff: string) => `Total: ${sizes}, ${diff}`,
    zipName: "webp-images.zip",
  },
} as const;
