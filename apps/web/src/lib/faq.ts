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
