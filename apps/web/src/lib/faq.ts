/**
 * Häufige Fragen für die Tool-Seiten (SEO und Vertrauen). Reiner Text, kein HTML: die
 * Komponente gibt alles escaped aus. Regeln (Test prüft): keine Gedankenstriche, keine
 * Versprechen wie "rechtssicher", jede Frage endet mit "?".
 */

export interface FaqItem {
  q: string;
  /** Absätze der Antwort. */
  a: readonly string[];
  /** Optionaler Link unter der Antwort (nur eigene Pfade oder EUR-Lex). */
  link?: { href: string; text: string };
}

export const EUR_LEX_AI_ACT =
  "https://eur-lex.europa.eu/legal-content/DE/TXT/?uri=CELEX:32024R1689";

export const LABEL_FAQ: readonly FaqItem[] = [
  {
    q: "Muss ich KI-Bilder kennzeichnen?",
    a: [
      "Das hängt vom Einzelfall ab. Art. 50 der KI-Verordnung verlangt unter anderem, dass Deepfakes als künstlich erzeugt offengelegt werden und dass Anbieter von KI-Systemen deren Ausgaben maschinenlesbar markieren.",
      "Viele Unternehmen kennzeichnen KI-Bilder auch ohne Pflicht, weil Kunden offenen Umgang mit KI schätzen. Dieses Tool hilft bei der Umsetzung, ersetzt aber keine Rechtsberatung.",
    ],
    link: { href: EUR_LEX_AI_ACT, text: "KI-Verordnung auf EUR-Lex" },
  },
  {
    q: "Was bedeuten die Varianten KI, Generiert und Modifiziert?",
    a: [
      "Die drei Varianten sind an die EU-Icons zur KI-Kennzeichnung angelehnt. „KI“ ist das kurze Label für alle Fälle. „Generiert“ passt, wenn das ganze Bild von einer KI erzeugt wurde. „Modifiziert“ passt, wenn ein echtes Foto mit KI bearbeitet oder ergänzt wurde.",
      "Mit „Generiert“ oder „Modifiziert“ schreibt das Tool auf Wunsch auch die passende maschinenlesbare Angabe in die Datei.",
    ],
  },
  {
    q: "Wo sollte das Label sitzen und wie groß sollte es sein?",
    a: [
      "Üblich ist eine Ecke, meist unten rechts. Wichtig ist, dass das Label auf den ersten Blick erkennbar bleibt und nicht vom Bildinhalt verschluckt wird. Wählen Sie Schwarz auf hellen und Weiß auf dunklen Bildern.",
      "Die Standardgröße von 8 % der kürzeren Bildkante ist auf Websites gut lesbar. Halbtransparente Varianten nur verwenden, wenn das Label trotzdem klar sichtbar ist.",
    ],
  },
  {
    q: "Werden meine Bilder hochgeladen?",
    a: [
      "Nein. Das Label wird direkt in Ihrem Browser auf das Bild gezeichnet. Die Bilder verlassen Ihr Gerät nicht und werden nirgends gespeichert.",
    ],
  },
  {
    q: "Was ist der maschinenlesbare Hinweis (IPTC)?",
    a: [
      "IPTC ist ein verbreiteter Standard für Bild-Metadaten. Die Angabe „DigitalSourceType“ sagt Programmen, ob ein Bild mit KI erzeugt oder bearbeitet wurde. Suchmaschinen, soziale Netzwerke und Bildverwaltungen können sie auslesen.",
      "Das Tool schreibt die Angabe in JPG, PNG und WebP. Sie ist unsichtbar und ergänzt das sichtbare Label.",
    ],
  },
  {
    q: "Bleibt der Hinweis auf meiner Website erhalten?",
    a: [
      "Das sichtbare Label ja, es ist Teil des Bildes. Den unsichtbaren Metadaten-Hinweis entfernen viele Systeme beim Hochladen oder Verkleinern, auch WordPress bei den erzeugten Bildgrößen.",
      "Für WordPress entwickeln wir dafür das kostenlose Plugin Klarbild. Es erkennt KI-Bilder beim Upload und schreibt den Hinweis in alle Bildgrößen.",
    ],
    link: { href: "/klarbild/", text: "Mehr zu Klarbild" },
  },
  {
    q: "Erkennt das Tool, ob ein Bild mit KI erstellt wurde?",
    a: [
      "Nur anhand der Metadaten. Viele KI-Programme hinterlassen dort Spuren, etwa einen C2PA-Nachweis oder den Namen des Generators. Fehlen die Metadaten, kann ein Bild trotzdem mit KI erzeugt sein. Die Einschätzung ist ein Hinweis, kein Beweis.",
    ],
  },
];

export const WEBP_FAQ: readonly FaqItem[] = [
  {
    q: "Werden meine Bilder hochgeladen?",
    a: [
      "Nein. Die Umwandlung läuft komplett in Ihrem Browser. Die Bilder verlassen Ihr Gerät nicht und werden nirgends gespeichert.",
    ],
  },
  {
    q: "Welche Qualität soll ich wählen?",
    a: [
      "Für Fotos auf Websites ist 80 bis 85 meist ideal: kaum ein sichtbarer Unterschied, aber deutlich kleinere Dateien. Für Grafiken mit Schrift oder feinen Linien lohnt sich 90 oder mehr.",
    ],
  },
  {
    q: "Wie viel kleiner wird die Datei?",
    a: [
      "Das hängt vom Bild ab. Fotos werden gegenüber JPG oft spürbar kleiner, gegenüber PNG häufig um ein Vielfaches. Das Tool zeigt die Größe vorher und nachher für jedes Bild.",
      "Manchmal ist die WebP-Datei größer als das Original, zum Beispiel bei stark komprimierten JPGs. Dann sagt das Tool es Ihnen, und Sie behalten besser das Original.",
    ],
  },
  {
    q: "Kann WordPress WebP-Bilder verwenden?",
    a: [
      "Ja. WordPress unterstützt WebP seit Version 5.8 ohne Plugin. Sie laden die WebP-Datei wie jedes andere Bild in die Mediathek. Auch die meisten Website-Baukästen kommen mit WebP zurecht.",
    ],
  },
  {
    q: "Zeigen alle Browser WebP an?",
    a: [
      "Alle aktuellen Browser zeigen WebP an, auch Safari auf iPhone und Mac. Ältere Safari-Versionen können WebP nicht speichern. Dann meldet das Tool das, statt eine falsche Datei zu liefern.",
    ],
  },
  {
    q: "Bleibt die Transparenz erhalten?",
    a: [
      "Ja, transparente PNGs bleiben transparent. Animierte GIFs werden als Standbild umgewandelt.",
    ],
  },
  {
    q: "Gehen beim Umwandeln Metadaten verloren?",
    a: [
      "Ja, EXIF-Daten, Kamerainfos und C2PA-Nachweise werden nicht übernommen. Bewahren Sie das Original auf.",
      "Eine Ausnahme machen wir: Enthält das Original einen KI-Hinweis, schreibt das Tool ihn als IPTC-Angabe in die WebP-Datei. So bleibt die maschinenlesbare Kennzeichnung erhalten.",
    ],
    link: { href: "/tools/ki-label-generator/", text: "Zum KI-Label-Generator" },
  },
];

/* Englische Fassung (T30). Gleiche Regeln: keine Gedankenstriche, keine Versprechen. */

export const EUR_LEX_AI_ACT_EN =
  "https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX:32024R1689";

export const LABEL_FAQ_EN: readonly FaqItem[] = [
  {
    q: "Do I have to label AI images?",
    a: [
      "It depends on the individual case. Among other things, Article 50 of the EU AI Act requires deepfakes to be disclosed as artificially generated and providers of AI systems to mark their outputs in a machine-readable way.",
      "Many businesses label AI images even without an obligation, because customers value openness about AI. This tool helps you do it, but it does not replace legal advice.",
    ],
    link: { href: EUR_LEX_AI_ACT_EN, text: "EU AI Act on EUR-Lex" },
  },
  {
    q: "What do the variants AI, Generated and Modified mean?",
    a: [
      "The three variants are based on the EU icons for AI labelling. “AI” is the short label for all cases. “Generated” fits when the whole image was created by an AI. “Modified” fits when a real photo was edited or extended with AI.",
      "With “Generated” or “Modified” the tool can also write the matching machine-readable information into the file.",
    ],
  },
  {
    q: "Where should the label go and how big should it be?",
    a: [
      "A corner is common, usually bottom right. What matters is that the label is recognisable at first glance and does not get lost in the image. Choose black on light images and white on dark ones.",
      "The default size of 8 % of the shorter image edge is easy to read on websites. Only use the semi-transparent variants if the label is still clearly visible.",
    ],
  },
  {
    q: "Are my images uploaded?",
    a: [
      "No. The label is drawn onto the image directly in your browser. Your images never leave your device and are not stored anywhere.",
    ],
  },
  {
    q: "What is the machine-readable notice (IPTC)?",
    a: [
      "IPTC is a widely used standard for image metadata. The field “DigitalSourceType” tells software whether an image was created or edited with AI. Search engines, social networks and asset management systems can read it.",
      "The tool writes this field into JPG, PNG and WebP. It is invisible and complements the visible label.",
    ],
  },
  {
    q: "Does the notice survive on my website?",
    a: [
      "The visible label does, because it is part of the image. Many systems strip the invisible metadata when uploading or resizing, including WordPress for the image sizes it generates.",
      "For WordPress we are building the free plugin Klarbild. It detects AI images on upload and writes the notice into every image size.",
    ],
    link: { href: "/en/klarbild/", text: "More about Klarbild" },
  },
  {
    q: "Does the tool detect whether an image was made with AI?",
    a: [
      "Only from the metadata. Many AI tools leave traces there, such as a C2PA credential or the name of the generator. If the metadata is missing, an image can still have been created with AI. The assessment is a hint, not proof.",
    ],
  },
];

export const WEBP_FAQ_EN: readonly FaqItem[] = [
  {
    q: "Are my images uploaded?",
    a: [
      "No. The conversion runs entirely in your browser. Your images never leave your device and are not stored anywhere.",
    ],
  },
  {
    q: "Which quality should I choose?",
    a: [
      "For photos on websites, 80 to 85 is usually ideal: hardly any visible difference, but much smaller files. For graphics with text or fine lines, 90 or more is worth it.",
    ],
  },
  {
    q: "How much smaller will the file be?",
    a: [
      "That depends on the image. Photos are often noticeably smaller than JPG and frequently many times smaller than PNG. The tool shows the size before and after for every image.",
      "Sometimes the WebP file is larger than the original, for example with heavily compressed JPGs. The tool tells you, and you are better off keeping the original.",
    ],
  },
  {
    q: "Can WordPress use WebP images?",
    a: [
      "Yes. WordPress supports WebP since version 5.8 without a plugin. You upload the WebP file to the media library like any other image. Most website builders handle WebP as well.",
    ],
  },
  {
    q: "Do all browsers display WebP?",
    a: [
      "All current browsers display WebP, including Safari on iPhone and Mac. Older Safari versions cannot save WebP. In that case the tool tells you instead of delivering a broken file.",
    ],
  },
  {
    q: "Is transparency preserved?",
    a: ["Yes, transparent PNGs stay transparent. Animated GIFs are converted to a still image."],
  },
  {
    q: "Is metadata lost during conversion?",
    a: [
      "Yes, EXIF data, camera information and C2PA credentials are not kept. Keep your original.",
      "We make one exception: if the original contains an AI notice, the tool writes it into the WebP file as IPTC information. That way the machine-readable label is preserved.",
    ],
    link: { href: "/en/tools/ai-label-generator/", text: "Go to the AI label generator" },
  },
];
