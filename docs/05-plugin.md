# Konzept: Klarbild (WordPress-Plugin)

Stand 27.11.2026 (T18). Entwurf von Claude, Annahmen sind markiert.

## Problem

KMU und Agenturen laden KI-Bilder in die WordPress-Mediathek. Dort passiert heute dreierlei:

1. Niemand merkt sich, welches Bild KI ist. Nach drei Monaten weiß es keiner mehr.
2. Ein sichtbarer Hinweis fehlt oder wird von Hand in Bildunterschriften getippt, uneinheitlich.
3. Maschinenlesbare Herkunftsdaten (IPTC, C2PA) gehen verloren: WordPress erzeugt Bildgrößen neu, Bildoptimierer und WebP-Plugins entfernen Metadaten.

Klarbild löst das dort, wo das Bild in die Website kommt: beim Upload.

## Zielgruppe

- KMU mit WordPress, die KI-Bilder für Blog, Produkte, Social nutzen (Marketing-Verantwortliche, keine Entwickler).
- Agenturen wie dobsonstudio, die viele Kundenseiten betreuen und einen Nachweis brauchen, dass sie gekennzeichnet haben.

## Kernfunktionen

### Beim Upload erkennen

- Hook `wp_generate_attachment_metadata` (bzw. `add_attachment`): Original lesen, KI-Hinweise prüfen wie `packages/detect` (IPTC `DigitalSourceType`, C2PA-Manifest vorhanden, Generator-Tags in XMP/EXIF, PNG-Textchunks von A1111/ComfyUI).
- Port nach PHP, nur Lesen der ersten ~256 KB, keine Bildbearbeitung. Testfälle: dieselben Fixtures wie `packages/detect` (gemeinsame Erwartungsliste als JSON, damit TS und PHP gleich urteilen).
- Ergebnis als Attachment-Meta `_klarbild_status`: `ai`, `ai_partial`, `unclear`, `none`, plus `_klarbild_source` (`detected` / `manual`).

### Markieren und prüfen

- Mediathek: Spalte "KI", Filter "Nur KI-Bilder" / "Unklar", Sammelaktion "Als KI markieren" / "Kein KI-Bild".
- Anhang-Details und Bild-Block im Editor: Schalter "KI-generiert / Mit KI bearbeitet / Kein KI-Bild".
- Hinweis im Upload-Dialog, wenn Metadaten auf KI deuten, aber noch nicht bestätigt ist.

### Sichtbar kennzeichnen (ohne das Original zu verändern)

- Standard: HTML-Overlay. Filter auf `wp_get_attachment_image`, `the_content`/`render_block` (Bild-, Galerie-, Cover-Block) setzt ein kleines Label "KI" in die Bildecke, gestaltet nach `docs/04-label-spec.md`, als echtes HTML mit `aria-label`. Vorteile: Original bleibt unverändert, Label ist auch für Maschinen lesbar, abschaltbar.
- Zusätzlich optional: Text an `alt` oder Bildunterschrift anhängen ("KI-generiert").
- Optional: Label in die erzeugten Bildgrößen einbrennen (für Bilder, die außerhalb von WordPress weiterverwendet werden, z. B. per RSS oder Social-Vorschau). Original bleibt immer erhalten.
- Grenzen offen benennen: Theme-Bilder per CSS-Hintergrund oder Page-Builder mit eigenem Bild-Markup werden vom Overlay ggf. nicht erfasst. Liste getesteter Themes/Builder im Readme.

### Metadaten erhalten

- Nach dem Erzeugen der Bildgrößen (und WebP-Varianten, falls aktiv) schreibt Klarbild den IPTC-Hinweis per XMP neu in jede Variante, wenn das Bild als KI markiert ist. Gleiche Logik wie `packages/detect/src/embed.ts`, nach PHP portiert (JPEG APP1, PNG iTXt, WebP VP8X + XMP).
- Zu prüfen (Annahme): GD verwirft beim Skalieren alle Metadaten; Imagick behält laut WordPress-Kern einige Profile (u. a. IPTC/XMP), das variiert je nach Hoster. Deshalb immer neu schreiben statt auf Erhalt hoffen.
- Kompatibilität zu verbreiteten Optimierern (Smush, ShortPixel, EWWW, Imagify, WebP Express) testen: diese laufen oft später und entfernen Metadaten. Lösung: erneut schreiben nach deren Hook, wo möglich, sonst klarer Hinweis im Readme.

### Kennzeichnungs-Log

- Eigene Tabelle `wp_klarbild_log`: Datum, Anhang-ID, Dateiname, Status alt/neu, Quelle (erkannt/manuell), Benutzer, Art der Kennzeichnung (Overlay, Alt-Text, eingebrannt, IPTC).
- Ansicht unter Medien > Klarbild mit Filter und CSV-Export.

## Free vs. Pro

WordPress.org verbietet Trialware: Funktionen im kostenlosen Plugin dürfen nicht gesperrt sein und erst gegen Bezahlung freigeschaltet werden. SaaS-Anbindung ist erlaubt, wenn der Dienst echte Funktion liefert und im Readme dokumentiert ist. Keine Datenübertragung ohne ausdrückliche Zustimmung. Daraus folgt:

| Klarbild (kostenlos, wordpress.org)            | Pro (über kenntlich-Konto, später)                                    |
| ---------------------------------------------- | --------------------------------------------------------------------- |
| Erkennung beim Upload, Status in der Mediathek | Nachweis-PDF pro Website und Zeitraum (wer, was, wann, wie)           |
| Manuell markieren, Sammelaktionen              | Log zentral gespeichert, auch nach Plugin-Löschung oder Relaunch      |
| HTML-Overlay, Alt-Text-Zusatz                  | Mehrere Websites in einem Dashboard (Agentur-Modus)                   |
| IPTC in alle Bildgrößen schreiben              | Bestehende Mediathek prüfen (Massen-Scan in Etappen, mit Fortschritt) |
| Lokales Log mit CSV-Export                     | Mail bei neuen, unmarkierten KI-Uploads                               |
| Einbrennen in Bildgrößen                       | White-Label-PDF für Agenturen                                         |

Grundsatz: Das kostenlose Plugin ist für eine einzelne Website vollständig nützlich. Pro verkauft das, was über die einzelne Website hinausgeht: Nachweis, Zentrale, Agentur. Das passt zum Ziel "Nebeneinkommen mit wenig Aufwand" und ist mit den Richtlinien vereinbar.

Preis-Hypothese (zu validieren, nicht kommunizieren): Pro 49 € pro Jahr und Website, Agentur 149 € pro Jahr bis 25 Websites. Jahrespreise, weil WordPress-Käufer daran gewöhnt sind und weniger Abrechnungsaufwand entsteht.

Zahlungsbereitschaft testen, bevor Pro gebaut wird: Im Plugin (Einstellungsseite, nicht als Dashboard-Banner) ein Absatz "Nachweis-PDF und Agentur-Modus in Planung" mit Kontakt-Link. Zählung über die eigene Statistik nur auf unserer Website, nicht aus dem Plugin heraus.

## Technik

- PHP 7.4+ (Annahme, an WordPress-Mindestanforderungen orientiert), WordPress 6.2+. Keine Abhängigkeiten außer WordPress, kein Composer im ausgelieferten Plugin.
- Struktur: `klarbild.php`, `src/Detect/` (Parser), `src/Embed/` (XMP schreiben), `src/Admin/` (Mediathek, Einstellungen, Log), `src/Front/` (Overlay), `assets/` (CSS, kleines JS für den Block-Editor).
- Tests: PHPUnit für Parser und Embed mit den Fixtures aus `packages/detect` (PHP ist in der Session-Umgebung vorhanden). Integrationstest gegen WordPress später mit `wp-env` (braucht Docker, offen).
- Lizenz GPLv2 or later (Pflicht für wordpress.org). Gilt nur fürs Plugin, die SaaS bleibt unser Code.
- Ort im Repo: `apps/klarbild/` mit eigenem CI-Job (PHP-Lint + PHPUnit). Kein Einfluss auf den Cloudflare-Deploy.
- Datenschutz: Das Plugin sendet von sich aus nichts. Pro-Anbindung nur nach Eingabe eines API-Schlüssels, im Readme dokumentiert.

## Risiken

- Rechtslage: Art. 50 KI-VO gilt laut Verordnung ab 02.08.2026 (mögliche Übergangsfristen durch das EU-Digital-Omnibus-Paket vor Veröffentlichung prüfen) und betrifft je nach Fall Anbieter und Betreiber unterschiedlich. Klarbild verspricht keine Rechtssicherheit, nur Werkzeuge und Nachweis. Texte dazu vor Veröffentlichung durch Benjamin freigeben.
- Name: "Klarbild" muss im Plugin-Verzeichnis frei sein (Slug `klarbild`) und markenrechtlich passen (B5). Konnte ich nicht prüfen (wordpress.org blockiert automatische Abrufe).
- Review-Dauer im Plugin-Verzeichnis: oft mehrere Wochen (Annahme). Für das Ziel "eingereicht bis 25.12." früh einreichen, Basisversion klein halten.
- Konto bei wordpress.org nötig, das ist ein Account in Benjamins Namen (🧑).
- Konkurrenz: andere KI-Kennzeichnungs-Plugins können entstehen. Vorteil Klarbild: Metadaten-Erhalt, Nachweis-Log, Verbindung zum Label-Generator und deutsche Ausrichtung.

## Stand Grundgerüst (T20, 28.11.2026)

- `apps/klarbild/`: `klarbild.php` (Header, Autoloader für `Klarbild\` aus `src/`), `src/Plugin.php` (Hooks, Link "Settings" in der Plugin-Liste), `src/Settings.php` (Optionen `klarbild_settings`: Overlay an/aus + Ecke, Alt-Text-Zusatz an/aus + Text, IPTC schreiben an/aus; Whitelist-Sanitizer), `src/Admin/SettingsPage.php` (Einstellungen > Klarbild, Settings API, alles escaped, nur `manage_options`), `uninstall.php`, `readme.txt` (Platzhalter, vollständig in T24).
- Quelltexte der Oberfläche auf Englisch mit Text Domain `klarbild` (wordpress.org-Standard), deutsche Übersetzung (`languages/`) kommt mit T24.
- Tests: `tests/*Test.php` sind PHPUnit-Klassen mit WordPress-Stubs (`tests/bootstrap.php`). In der Session gibt es kein Packagist, deshalb läuft lokal `pnpm test:klarbild` (eigener Mini-Runner `tests/run-local.php`, gleiche Klassen). CI: Job `klarbild` mit PHP 7.4 und 8.3, PHP-Lint, echtes PHPUnit 9.6, Mini-Runner.
- Kein `package.json` im Plugin-Ordner, damit pnpm und der Cloudflare-Build es ignorieren.

## Stand Erkennung + Mediathek (T21, 28.11.2026)

- `src/Detect/` (Bytes, Containers, Fields, Detector): PHP-Port von `packages/detect` (JPEG/PNG/WebP-Container, EXIF IFD0, XMP, C2PA ohne CBOR-Parser, IPTC, 23 Generatoren, PNG-Text). Liest nur die ersten 256 KB des Originals (`wp_get_original_image_path`, sonst `get_attached_file`).
- Gleichheit TS = PHP: `packages/detect/test/expected.test.ts` schreibt `fixtures/expected.json` (alle Fixtures, ganze Datei und abgeschnittene Anfänge, 304 Fälle) und `fixtures/expected-fields.json` (Beispielwerte für jeden Generator und Source Type). `tests/ParityTest.php` vergleicht das komplette Ergebnis. Nach Änderungen an der Erkennung: `UPDATE_EXPECTED=1 pnpm test`, dann `pnpm test:klarbild`.
- `src/Media/Status.php`: Post-Meta `_klarbild_status` (ai, ai_partial, unclear, none; fehlt = nicht geprüft), `_klarbild_source` (detected/manual), `_klarbild_detected`, `_klarbild_generator`. Erkennung per Filter `wp_generate_attachment_metadata` (auch REST/Block-Editor). Ein von Hand gesetzter Status wird nie überschrieben. "none" aus der Erkennung heißt in der Oberfläche "Kein KI-Hinweis", nie "Kein KI-Bild".
- `src/Admin/MediaLibrary.php`: Spalte "KI" und Filter (Listenansicht), Sammelaktionen (KI-generiert, teilweise KI, kein KI-Bild, zurück auf automatisch; Rechte pro Bild geprüft), Auswahl "KI-Bild" in den Anhang-Details (auch in der Rasteransicht).
- Offen: Filter in der Rasteransicht (`ajax_query_attachments_args`), Hinweis im Upload-Dialog, bestehende Mediathek nachträglich prüfen (Pro: Massen-Scan; im Free-Plugin vorerst per Sammelaktion "zurück auf automatisch" nur für bereits geprüfte Bilder). Test gegen echtes WordPress fehlt noch (kein Docker/wp-env in der Session), nur Stubs.
- Uninstall löscht die Einstellungen, behält aber den Status pro Bild (Nachweis).

## Stand Metadaten (T22, 28.11.2026)

- `src/Embed/Embedder.php`: schreibt IPTC `DigitalSourceType` als XMP in JPEG (APP1), PNG (iTXt) und WebP (VP8X + "XMP ", auch aus einfachem VP8/VP8L, Alpha bleibt). Gleiches Paket wie der Label-Generator (`buildXmp`, geprüft über `expected-fields.json`). Vorhandenes XMP bleibt erhalten (z. B. Copyright), nur der Source Type wird gesetzt oder ersetzt (Attribut-, Element- und `rdf:resource`-Form); sonst eigene `rdf:Description`. Immer genau ein XMP-Paket. Abgeschnittene oder unbekannte Dateien, komprimiertes PNG-XMP und XMP über 64 KB in JPEG bleiben unangetastet. Ergebnis wird vor dem Schreiben mit dem Detector gegengeprüft.
- `src/Embed/Writer.php`: nach dem Upload (Filter-Priorität 99, nach der Erkennung) und nach manueller Änderung (Action `klarbild_status_changed`) für Status `ai` (trainedAlgorithmicMedia) und `ai_partial` (compositeWithTrainedAlgorithmicMedia). Betrifft alle Bildgrößen, die `-scaled`-Datei und Zusatzformate in `sources`, nie das hochgeladene Original. Nur Dateinamen aus dem Upload-Ordner, Schreiben über Temp-Datei + `rename`. Abschaltbar in den Einstellungen.
- Geprüft: Roundtrip auf allen Fixtures, mit GD erzeugte JPEG/PNG/WebP (verlustbehaftet, verlustfrei, mit Alpha) bleiben dekodierbar, Pillow liest XMP und Bild.
- Offen: Status zurück auf "kein KI-Bild" entfernt den Hinweis nicht wieder aus den Größen. Optimierer, die nach Priorität 99 oder per Cron laufen (Smush, ShortPixel, EWWW, Imagify), sind nicht getestet.

## Stand Overlay + Alt-Text (T23, 29.11.2026)

- `src/Front/Overlay.php` + `assets/klarbild.css`: sichtbares Label "KI" (Variante "Kurz" aus `docs/04-label-spec.md`, 32 px, ab 900 px Fensterbreite 36 px, 8 px Randabstand) für Status `ai` und `ai_partial`. "unclear" bekommt kein Label, das entscheidet ein Mensch. Label ist echtes HTML mit `role="img"` und `aria-label` ("AI-generated image" / "Image edited with AI"), `pointer-events: none`, damit Links im Bild klickbar bleiben.
- Wo: Bilder im Inhalt (`wp_content_img_tag`, Classic Editor, Bild- und Galerie-Block), Bilder aus `wp_get_attachment_image` (Beitragsbilder, Galerie-Shortcode, die meisten Themes), Cover-Block (`render_block_core/cover`, Label im Block, auch mit Beitragsbild). Das `<img>` wird in ein `<span class="klarbild">` gelegt, markiert mit `data-klarbild`, damit nichts doppelt kommt. Bilder mit `width:100%` (Seitenverhältnis im Bild-Block) bekommen einen Block-Wrapper.
- Einstellungen: an/aus, Ecke, Farbe (Schwarz, Weiß, 50 %-Varianten mit Hinweis auf Erkennbarkeit). Alt-Text-Zusatz (aus per Standard): "Team am See (KI-generiert)", eigener Text für teilweise KI ("Mit KI bearbeitet"). Leerer Alt-Text (dekorativ) bleibt leer, nichts doppelt.
- Kein Label im Admin, in Feeds (dort nur Alt-Text-Zusatz), bei Icons und Bildern unter 96 px. Filter für Themes: `klarbild_show_label` (pro Bild und Ort: `content`, `attachment`, `cover`), `klarbild_label_text`.
- Geprüft: 27 neue PHP-Tests (u. a. Escaping, keine Doppelung, Cover), Darstellung in Chromium mit vom PHP erzeugtem Markup (Bild-Block mit Link, volle Breite, schmale Spalte, Cover, alle Ecken und Farben).
- Offen: Test gegen echtes WordPress mit verbreiteten Themes (Twenty Twenty-Five, Astra, GeneratePress) und Page-Buildern (Elementor, Divi). CSS-Hintergründe werden nicht erfasst (im Einstellungstext genannt). Themes mit Selektoren wie `figure > img` können durch den Wrapper anders aussehen.

## Stand Log (T24a, 29.11.2026)

- `src/Log/Log.php`: Tabelle `wp_klarbild_log` (dbDelta, beim Aktivieren und nach Updates über `klarbild_db_version`). Eintrag bei jeder echten Status-Änderung (Erkennung, von Hand, Sammelaktion, zurück auf automatisch; Action `klarbild_status_recorded` aus `Status`) und bei jedem IPTC-Schreiben (`klarbild_iptc_written`, Anzahl Dateien). Gespeichert: Zeit (UTC), Anhang-ID, Dateiname zum Zeitpunkt, Ereignis, alt/neu, Quelle, Benutzer-ID + Login. Kein Eintrag ohne Änderung. Fehlt die Tabelle, läuft der Upload trotzdem.
- `src/Admin/LogPage.php`: Medien > Klarbild log (nur `manage_options`), Filter Status/Ereignis, 50 pro Seite, CSV-Export über `admin-post.php` mit Nonce. CSV: UTF-8 mit BOM, Semikolon (Filter `klarbild_csv_delimiter`), älteste zuerst, Keyset-Paging in 500er-Schritten, Schutz gegen Formeln (CSV-Injection).
- Uninstall behält die Tabelle (Nachweis), löscht nur Optionen. Datenschutz-Hinweis fürs Readme: Log enthält Login-Namen der Redakteure.
- Tests: 19 PHP-Tests, `$wpdb` in den Tests auf SQLite (PDO), Schema wird dafür übersetzt.

## Stand Readme, Übersetzung, ZIP (T24b, 30.11.2026)

- `readme.txt` auf Englisch im wordpress.org-Format: Beschreibung, "Was Klarbild nicht tut", Installation, FAQ, Abschnitt Privacy (Log speichert Login-Namen, Tabelle bleibt nach Löschung), Changelog. Kein Rechtsberatungs-Versprechen. Screenshots fehlen bewusst (kommen mit B8).
- Übersetzung: `languages/klarbild.pot` (73 Strings inkl. Plugin-Beschreibung), `klarbild-de_DE.po` (du, wie der WordPress-Kern) und `klarbild-de_DE_formal.po` (Sie). MO-Dateien entstehen beim ZIP-Bau, liegen nicht im Repo. Sobald das Plugin auf wordpress.org ist, kommen Sprachpakete über translate.wordpress.org; die mitgelieferten Dateien sind der Fallback.
- Werkzeuge in `apps/klarbild/build/` (nicht im ZIP), reines PHP, weil die Session weder gettext noch WP-CLI hat: `pnpm i18n:klarbild` schreibt die POT (bricht ab bei falscher Text-Domain, Variablen statt Text, Platzhalter ohne `translators:`-Kommentar), `pnpm zip:klarbild` baut `apps/klarbild/dist/klarbild-<version>.zip` (Ordner `klarbild/`, ohne Tests/Build, reproduzierbar, bricht ab bei abweichenden Versionen oder veralteter POT).
- CI baut das ZIP bei jedem Push und hängt es als Artifact `klarbild-plugin-zip` an (GitHub > Actions > letzter CI-Lauf > Artifacts, 30 Tage). Das ist die Ersatzquelle für B8; einfacher ist WordPress Playground mit `docs/playground/klarbild.json` (ein Klick, Anleitung `docs/playground/README.md`).
- Tests (`tests/BuildTest.php`, 7): POT aktuell, Extraktor findet Fehler, PO-Parser, Übersetzungen vollständig mit gleichen Platzhaltern und ohne Gedankenstriche, du/Sie getrennt, MO-Format (Gegenprobe mit Python `gettext`), Readme-Regeln (Versionen gleich, max. 5 Tags, Kurzbeschreibung max. 150 Zeichen), ZIP-Inhalt (Gegenprobe mit `ZipArchive` und `unzip -t`).
- Vor Einreichung (B7) prüfen: "Tested up to" auf die aktuelle WordPress-Version setzen, sobald B8 gelaufen ist; `Contributors` muss der wordpress.org-Benutzername sein; Plugin Check (offizielles Plugin) über das ZIP laufen lassen.

## Vorschlag Tickets

1. **T20** Klarbild-Grundgerüst in `apps/klarbild/` (Plugin-Header, Einstellungsseite, CI-Job PHP-Lint + PHPUnit), ohne Funktion.
2. **T21** PHP-Port der Erkennung (IPTC, C2PA vorhanden, Generator-Tags, PNG-Text) mit gemeinsamen Fixtures, Status beim Upload speichern, Mediathek-Spalte + Filter + Sammelaktion.
3. **T22** IPTC in alle Bildgrößen schreiben (Port von `embed.ts`), Roundtrip-Tests.
4. **T23** HTML-Overlay + Alt-Text-Zusatz, Einstellungen.
5. **T24** Lokales Log + CSV-Export, Readme für wordpress.org (Englisch + Deutsch; Annahme: das Verzeichnis erwartet ein englisches Readme, vor Einreichung prüfen), Screenshots.
6. 🧑 **B7** wordpress.org-Konto anlegen, Slug `klarbild` prüfen, Plugin einreichen (ZIP liefert Claude).
