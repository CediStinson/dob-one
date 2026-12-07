import type { DetectResult, Verdict } from "@dob-one/detect";
import type { Lang } from "../i18n.ts";

export interface VerdictText {
  tone: "ai" | "partial" | "unclear" | "none";
  title: string;
  detail: string;
}

const TEXTS_DE: Record<Verdict, VerdictText> = {
  ai: {
    tone: "ai",
    title: "KI-Hinweis in den Metadaten",
    detail: "Die Datei enthält Angaben, die auf eine Erzeugung mit KI hindeuten.",
  },
  ai_partial: {
    tone: "partial",
    title: "Hinweis auf KI-Bearbeitung",
    detail: "Die Metadaten deuten auf eine Montage oder Bearbeitung mit KI hin.",
  },
  unclear: {
    tone: "unclear",
    title: "Herkunftsdaten ohne KI-Angabe",
    detail: "Ein C2PA-Nachweis ist vorhanden, eine KI-Angabe ist darin nicht lesbar.",
  },
  none: {
    tone: "none",
    title: "Keine KI-Hinweise in den Metadaten",
    detail: "Das ist kein Beweis. Metadaten fehlen oft, etwa nach Screenshots oder Export.",
  },
};

const TEXTS_EN: Record<Verdict, VerdictText> = {
  ai: {
    tone: "ai",
    title: "AI notice in the metadata",
    detail: "The file contains information that points to creation with AI.",
  },
  ai_partial: {
    tone: "partial",
    title: "Notice of AI editing",
    detail: "The metadata points to a composite or editing with AI.",
  },
  unclear: {
    tone: "unclear",
    title: "Provenance data without AI information",
    detail: "A C2PA credential is present, but no AI information can be read from it.",
  },
  none: {
    tone: "none",
    title: "No AI notices in the metadata",
    detail:
      "This is not proof. Metadata is often missing, for example after screenshots or exports.",
  },
};

export function describe(
  result: Pick<DetectResult, "verdict" | "generator">,
  lang: Lang = "de",
): VerdictText {
  const base = (lang === "en" ? TEXTS_EN : TEXTS_DE)[result.verdict];
  if (result.generator && (result.verdict === "ai" || result.verdict === "ai_partial")) {
    const found = lang === "en" ? "Detected" : "Erkannt";
    return { ...base, detail: `${base.detail} ${found}: ${result.generator}.` };
  }
  return base;
}
