# BACKLOG

Regeln: Jede Session nimmt das oberste offene Ticket ohne 🧑 (🧑 = braucht Benjamin). Fertige Tickets nach unten in "Erledigt" mit Datum.

## Offen

### Fokus ab 26.11. nachmittags (Entscheidung nach Test durch Benjamin)

Website-Check ist geparkt: listet Logos, Teamfotos usw., erkennt eingebrannte Labels nicht, der Nutzer muss alles selbst beurteilen. Kein echter Nutzen. Wert liegt dort, wo das Bild entsteht und gekennzeichnet wird.

- [ ] 🧑 **B9** (nach B2) Google Search Console einrichten und Sitemap einreichen. Anleitung: `docs/06-launch.md` Schritt 6.
- [ ] 🧑 **B8** Klarbild einmal in echtem WordPress ausprobieren (10 Min., kostenlos, nichts installieren): **ein Klick** auf https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/CediStinson/dob-one/main/docs/playground/klarbild.json startet WordPress im Browser mit Klarbild, Deutsch, zwei Demo-Bildern und Testbeitrag. Prüfliste und 4 Screenshots für wordpress.org: `docs/playground/README.md`. Claude kann Playground in der Session nicht starten.
- [ ] 🧑 **B7** (nach B8) wordpress.org-Konto anlegen, Slug `klarbild` prüfen (Claude kommt nicht an wordpress.org), Plugin einreichen.

### Sprint 1: Fundament + erstes Free Tool

- [ ] 🧑 **B6** Statistik einschalten (5 Min., kostenlos): D1-Datenbank `dob-one-stats` anlegen, Database ID hier eintragen, Secret `STATS_PASSWORD` setzen. Anleitung: `docs/setup-cloudflare.md` > B6. Danach trägt Claude das Binding ein (nächster Lauf prüft das Feld).
  - Database ID: `afdd8083-64e1-452c-8ccc-502318326625` (27.11., in `wrangler.jsonc` eingetragen). Offen: Secret `STATS_PASSWORD`, falls noch nicht gesetzt.

- [ ] 🧑 **B2** Domain kaufen (danach Custom Domain verbinden, `docs/06-launch.md` Schritt 2). kenntlich.de vergeben, .ai zu teuer. **kenntlich.eu** kaufen (Fallback kenntlich.app via Cloudflare). Benjamin: Abend 27.11. oder 28.11. Claude kann Verfügbarkeit nicht prüfen (Shell blockiert). Marke: "kenntlich. Ein Produkt von dobsonstudio". Klarbild bleibt Name des WP-Plugins.
- [ ] 🧑 **B5** Registerabfrage "kenntlich" und "klarbild" in TMview/DPMAregister (10 Min., kostenlos, Anleitung in `docs/03-marke.md`), Treffer dort eintragen.

### Sprint 2: Website-Check

- [ ] 🧑 **B3** (zurückgestellt) Supabase- und Resend-Account, erst wenn Login/Warteliste gebraucht werden.

### Sprint 3: Accounts + Report

- [ ] (geparkt 03.12.) **T10** Magic-Link-Login (Supabase), Scans speichern. Hängt am geparkten Website-Check und an B3, bringt in der Testphase nichts.
- [ ] (geparkt 03.12.) **T11** PDF-Report (im Browser generiert). Gleicher Grund wie T10.
- [ ] **T12** (zurückgestellt) Warteliste mit Double-Opt-in, erst wenn Traffic da ist und Pro kurz vor Start steht.
- [ ] 🧑 **B4** Impressum/Datenschutz freigeben. Beide Texte fertig als Entwurf, 6 Kreuzchen in `docs/b4-freigabe.md` (10 Min.).

### Geparkt

- [ ] (geparkt) **T6b** (DRINGEND) Crawl clientseitig steuern: Free-Plan erlaubt 10 ms CPU pro Request, ein Request für alle Seiten sprengt das (Error 1102 am 26.11.). Neuer Endpunkt `/api/page?url=` verarbeitet genau EINE Seite (Bilder, Skripte, Links, Inline nur Startseite), Browser führt die Warteschlange (bis 25 Seiten, robots.txt einmal via `/api/robots`). Rate-Limit auf Seiten statt Scans umstellen. Hotfix bis dahin: max. 10 Seiten, 512 KB HTML pro Seite, Inline-Skripte nur Startseite.
- [ ] (geparkt) **T14** Website-Check neu ausrichten (Entscheidung 26.11.): vom "KI-Detektor" zum Kennzeichnungs-Check. Pro Bild drei Spalten: (1) Herkunftsdaten (C2PA/IPTC/EXIF: KI-Hinweis / keine KI-Angabe / Metadaten entfernt), (2) Sichtbare Kennzeichnung erkannt? (3) Ihre Einschätzung: Nutzer markiert per Klick "KI-Bild ja/nein". Ergebnis: Liste "KI-Bild ohne sichtbares Label → kennzeichnen". Seitenweiter Hinweis, wenn kaum ein Bild Metadaten hat ("Ihr CMS entfernt Herkunftsdaten, maschinenlesbare Kennzeichnung geht verloren").
- [ ] (geparkt) **T15** Sichtbare Kennzeichnung im HTML erkennen: alt, title, figcaption, aria-label, Text im Umfeld des Bildes ("KI-generiert", "KI-Bild", "AI-generated", "mit KI erstellt" ...), EU-Icon-Bilder, unser eigenes Snippet. Signaturen in packages/detect mit Tests.
- [ ] (geparkt) **T16** (später) Eingebrannte Labels erkennen: OCR nur auf die 4 Bildecken, im Browser, selbst gehostet. Erst prüfen, ob Aufwand/Größe vertretbar ist.

## Erledigt

- [x] 2026-12-07 T30 (Wunsch Benjamin) Englische Fassung unter `/en/`: Startseite, Label-Generator, WebP-Tool, Klarbild-Seite, englische FAQ (je 7). Label zeichnet auf Englisch "AI GENERATED"/"AI MODIFIED", Dateinamen `-ai-label`, alle Meldungen der Tools zweisprachig. Sprachumschalter DE/EN (auch am Handy), `html lang`, `og:locale`, `hreflang` ab fester Domain, Sitemap mit allen 10 Seiten. Rechtstexte nur Deutsch (Footer sagt das). Seitenstile in gemeinsame CSS-Dateien verschoben, deutsche Seiten pixelgleich geprüft. 15 neue Tests (240 TS), Label- und WebP-Tool auf Englisch Ende-zu-Ende in Chromium.

- [x] 2026-12-06 T29 (Vorarbeit B4, alle offenen Tickets brauchen 🧑) Vollständige Datenschutzerklärung als Entwurf statt Kurzfassung: Verantwortlicher, Hosting Cloudflare (DPF, AV-Vertrag), Fehlerprotokoll (Workers Logs), IP nur kurz im Arbeitsspeicher fürs Rate-Limit, anonyme Zähler mit allen Ereignissen, Tools nur im Browser, Website-Check, E-Mail, keine Cookies, Rechte Art. 15 bis 21 und 77, LfDI Baden-Württemberg, Stand-Datum. Freigabe-Checkliste `docs/b4-freigabe.md` (6 Entscheidungen). Test `legal.test.ts` prüft Pflichtangaben, Ereignisse gegen den Code, Stand vs. Sitemap, Copy-Regeln auf Impressum und Datenschutz. 10 neue Tests (225 TS), Handy-Ansicht in Chromium geprüft.

- [x] 2026-12-05 T28 (Vorarbeit Launch, alle offenen Tickets brauchen 🧑) "Häufige Fragen" auf Label-Generator (7 Fragen: Pflicht nach Art. 50 ohne Rechtsberatungs-Versprechen, Varianten, Position/Größe, Upload, IPTC, Metadaten-Verlust in WordPress mit Verweis auf Klarbild, Erkennungsgrenzen) und WebP-Tool (7 Fragen: Upload, Qualität, Ersparnis, WordPress ab 5.8, Browser, Transparenz, Metadaten). Komponente `Faq.astro` mit `<details>`, Inhalte als reiner Text in `apps/web/src/lib/faq.ts`. Label-Generator mit SEO-Titel "KI-Bilder kennzeichnen". Test prüft Copy-Regeln (keine Gedankenstriche, keine Versprechen, Sie-Form, Links nur Sitemap/EUR-Lex). 10 neue Tests (215 TS), Desktop und Handy in Chromium geprüft.

- [x] 2026-12-04 T27 Vorarbeit B8: WordPress-Playground-Blueprint `docs/playground/klarbild.json` (Klarbild aus `main`, Deutsch, MO wird im Playground kompiliert, zwei selbst erzeugte Demo-Bilder per normalem Upload, Testbeitrag mit Bild-Blöcken und Beitragsbild), Prüfliste mit 9 Schritten und Screenshot-Plan in `docs/playground/README.md`. Blueprint gegen das offizielle Schema geprüft und kompiliert (`@wp-playground/blueprints` 3.1.67), Demo-Bilder in TS und PHP gleich erkannt (ai/none). 5 neue PHP-Tests (110 gesamt) inkl. Mutationsprobe. Nicht in echtem Playground gelaufen (Session kommt nicht hin).

- [x] 2026-12-03 T26 Klarbild-Seite `/klarbild/`: Funktionen, Eckdaten (kostenlos, GPL, sendet keine Daten, Deutsch/Englisch), ehrliche Grenzen, "Bald verfügbar" statt Download, Kontakt für frühe Tester und Agenturen, Label-Vorschau in Plugin-Maßen. In Sitemap, Footer und Startseite verlinkt. Desktop und Handy in Chromium geprüft. `Plugin URI` folgt mit der Domain (`docs/06-launch.md` Schritt 3).

- [x] 2026-12-03 T25 Launch-Vorbereitung SEO: `/robots.txt` und `/sitemap.xml` aus dem Worker (Adresse aus der Anfrage, nach dem Start feste Domain), zentrale Schalter `apps/web/src/site.ts` (`PRELAUNCH`, `SITE_ORIGIN`, Seitenliste), Open-Graph-Tags, `canonical`/`og:url` automatisch ab fester Domain, eigene 404-Seite (`not_found_handling`). Test hält Sitemap und noindex-Seiten synchron und verhindert Start ohne Domain. Launch-Checkliste `docs/06-launch.md`. Geprüft in workerd und mit `wrangler deploy --dry-run`. 8 neue Tests. T10/T11 geparkt.

- [x] 2026-11-30 T24b Klarbild bereit zum Einreichen (bis auf Screenshots): `readme.txt` Englisch im wordpress.org-Format mit FAQ und Privacy-Abschnitt (Log speichert Login-Namen), Übersetzung Deutsch du (`de_DE`) und Sie (`de_DE_formal`), POT mit 73 Strings. Eigene PHP-Werkzeuge (kein gettext in der Session): `pnpm i18n:klarbild` (POT, prüft Text-Domain und translators-Kommentare), `pnpm zip:klarbild` (reproduzierbares ZIP ohne Tests, MO kompiliert). CI hängt das ZIP als Artifact an. 7 neue PHP-Tests (105 gesamt), Gegenprobe mit Python gettext, ZipArchive, unzip.

- [x] 2026-11-29 T24a Klarbild-Log: Tabelle `wp_klarbild_log` (jede Status-Änderung und jedes IPTC-Schreiben mit Zeit, Datei, alt/neu, Quelle, Benutzer), Medien > Klarbild log mit Filter und Seiten, CSV-Export (Nonce, nur Admins, BOM, Semikolon, Schutz gegen Formeln, große Logs in Etappen). Tabelle bleibt bei Deinstallation. 19 neue PHP-Tests (98 gesamt), CI mit pdo_sqlite.

- [x] 2026-11-29 T23 Klarbild zeigt auf der Website ein Label "KI" (Spec-Variante "Kurz", HTML mit `role="img"`/`aria-label`, Original unverändert) für KI- und Teil-KI-Bilder: Inhalt (Bild-, Galerie-Block, Classic), Beitragsbilder/`wp_get_attachment_image`, Cover-Block. Einstellungen Ecke + 4 Farben, Alt-Text-Zusatz mit eigenem Text für teilweise KI (leerer Alt bleibt leer). Nicht im Admin, nicht in Feeds, nicht unter 96 px, keine Doppelung, Theme-Filter `klarbild_show_label`. 27 neue PHP-Tests (79 gesamt), Darstellung in Chromium geprüft. Noch nicht gegen echtes WordPress/Themes getestet.

- [x] 2026-11-28 T22 Klarbild schreibt den KI-Hinweis (IPTC als XMP) in alle erzeugten Bildgrößen, `-scaled` und Zusatzformate, nie ins Original. Vorhandenes XMP bleibt erhalten, genau ein Paket, kaputte Dateien unangetastet, atomisches Schreiben. Auch nach manueller Änderung. 52 PHP-Tests inkl. GD-Roundtrip (JPEG/PNG/WebP, Alpha), Gegenprobe mit Pillow.

- [x] 2026-11-28 T21 Klarbild erkennt KI-Bilder beim Upload: PHP-Port von `packages/detect` (`src/Detect/`), gemeinsame Erwartungsliste `packages/detect/fixtures/expected.json` + `expected-fields.json` (304 Datei-/Anfangsfälle, alle 23 Generatoren, Source Types), PHP liefert exakt das gleiche Ergebnis wie TS. Status als Post-Meta, manueller Status hat Vorrang. Mediathek: Spalte, Filter, 4 Sammelaktionen mit Rechteprüfung, Auswahl in den Anhang-Details (auch Rasteransicht). 41 PHP-Tests. Noch nicht gegen echtes WordPress getestet (nur Stubs).

- [x] 2026-11-28 T20 Klarbild-Grundgerüst `apps/klarbild/`: Plugin-Header (GPL, PHP 7.4+, WP 6.2+), Autoloader, Einstellungsseite (Overlay + Ecke, Alt-Text-Zusatz, IPTC schreiben) mit Whitelist-Sanitizer und Escaping, `uninstall.php`, Platzhalter-Readme. 21 PHP-Tests mit WP-Stubs (u. a. Escaping per Mutationsprobe geprüft), lokal `pnpm test:klarbild`, CI-Job PHP 7.4/8.3 mit Lint + PHPUnit 9.6.

- [x] 2026-11-27 T18 Konzept `docs/05-plugin.md`: Erkennung beim Upload, HTML-Overlay statt Bildveränderung, IPTC in alle Bildgrößen, lokales Log. Free vollständig (wordpress.org verbietet Trialware), Pro über kenntlich-Konto (Nachweis-PDF, zentrales Log, Agentur-Dashboard, Massen-Scan). Preis-Hypothese 49 €/Jahr bzw. 149 €/Jahr Agentur. Tickets T20 bis T24 + B7 angelegt.

- [x] 2026-11-27 T13 Free Tool 2 unter `/tools/bild-in-webp-umwandeln/`: PNG/JPG/WebP/AVIF/GIF/BMP in WebP, komplett im Browser, Qualität 50 bis 100 (Standard 82), optional max. Kantenlänge 2560/1920/1280, Vorher/Nachher-Größe pro Bild und gesamt, ehrlicher Hinweis wenn WebP größer wird, ZIP für alle, erkannter KI-Hinweis wird als IPTC in die WebP übernommen. Klare Meldung, wenn der Browser kein WebP schreibt. Verlinkt auf Startseite und im Footer, zählt `webp_export`. 5 Tests, Playwright-Durchlauf.

- [x] 2026-11-27 T19 Anonyme Statistik: `POST /api/hit` und `/api/event` per `sendBeacon` (Pfad, Referrer-Domain, `label_export` mit Bildanzahl, `contact_click`, `webp_export` vorbereitet), strenge Prüfung, Bot-Filter, Rate-Limit, keine IP/kein User-Agent gespeichert. Tageszähler in D1 (Tabelle legt der Worker selbst an), `/stats` mit Basic Auth (`STATS_PASSWORD`), `noindex`, Hinweis "keine eindeutigen Besucher". Auto-Provisioning bewusst nicht genutzt: Builds-Token hat kein D1-Recht, Deploy würde brechen (→ B6). Datenschutz-Entwurf und Footer ("ohne Tracking von Personen") angepasst. Nachbesserung (2. Lauf 27.11.): Hinweisseiten statt Fehler bei fehlendem Passwort/DB/D1-Ausfall, kein Lesen ohne `content-length`, D1Store-Tests, Ende-zu-Ende mit echtem Browser (sendBeacon, keine Cookies, kein Storage), Schritt-für-Schritt-Anleitung B6. 23 Tests.

- [x] 2026-11-27 T4d Label-Generator nach `docs/04-label-spec.md`: Modus "KI-Label" (Kurz/GEN/MOD, Geometrie nach Spec, 4 Farben inkl. 50 % mit Erkennbarkeits-Hinweis, Größe 4 bis 20 %) und "Eigener Text" (Vorlage oder bis 100 Zeichen, Graustufe, Deckkraft, Schriftgröße, Schatten in Gegenfarbe, Zeilenumbruch). Export wählbar (Original/PNG/JPG/WebP, Qualität 0,9, JPG weiß hinterlegt, Fallback wenn Browser kein WebP schreibt). GEN/MOD setzt passende IPTC-Angabe. 14 neue Tests, Playwright-Durchlauf.
- [x] 2026-11-27 T3c Warteliste entfernt, ersetzt durch Kontakt-Hinweis (mailto:info@dobsonstudio.com), Datenschutz-Entwurf angepasst. Es wird nichts gespeichert.
- [x] 2026-11-27 T17 Startseite neu auf den Label-Generator ("KI-Bilder in 10 Sekunden richtig kennzeichnen"), Website-Check aus Navigation und Startseite entfernt (Seite erreichbar, `noindex` auch nach dem Start über `Base`-Prop).
- [x] 2026-11-26 T4e Sicherheitscheck: kein `innerHTML`/`set:html`/`eval` im Frontend (als Test festgeschrieben), Links nur http(s) (`safeHref`), präpariertes JPEG mit Skript im XMP zeigt nur unseren Generatornamen. Playwright-Durchlauf mit bösartigen Scan-Daten und Bild: kein Dialog, kein eingeschleustes Element. 5 Tests.
- [x] 2026-11-26 T9 Chatbot-Erkennung: 36 Signaturen in `packages/detect/src/chatbots.ts` (KI-Bots und Live-Chats mit optionaler KI), Scanner liefert zusätzlich `inlineUrls` aus Inline-Skripten (begrenzt), Website-Check zeigt Chatbots, Empfehlung und Begrüßungstext. Echttest des Crawlers gegen pypi.org (9 Seiten, 61 Bilder). 16 neue Tests.
- [x] 2026-11-26 T8 KI-Website-Check unter `/tools/ki-website-check/`: Scan + Bildprüfung im Browser (4 parallel, Fallback auf Größenvariante), Fortschritt, Kacheln, Empfehlungen, Bildliste (KI-Funde oben), Seitenliste mit Fehlertexten, Label-Snippet mit Kopieren, 429 freundlich (auch mitten in der Bildprüfung, Rest "nicht geprüft"). Scan-Inhalte nur per `textContent`. Fix: `[hidden]` wurde von `.btn` überschrieben. 22 Tests, Playwright-Durchlauf mit Mock-API.
- [x] 2026-11-26 T7 `/api/img?src=`: erste 256 KB (Range + Abbruch), nur image/\*, Ausgabe als octet-stream mit nosniff/Sandbox-CSP, SSRF-Schutz auch über Redirects, Rate-Limit.
- [x] 2026-11-26 T6 `/api/scan?url=`: Crawler bis 25 Seiten mit HTMLRewriter, robots.txt, Budget 45 Subrequests, 6 parallel, 150 Bilder, Skripte/iframes für T9, SSRF-Schutz, Rate-Limit pro IP. 44 neue Tests (lol-html als WASM), Produktionsparser in workerd geprüft.
- [x] 2026-11-26 T2b Markenrecherche `docs/03-marke.md`: Websuche ohne Kollision, Register selbst nicht abfragbar (→ B5), Hauptrisiko: "kenntlich" ist beschreibend, eher Wort-Bild-Marke.
- [x] 2026-11-26 T2c Tests für 5 echte C2PA-Dateien (c2pa-org): A → none, C/CA/XCA/E-sig → unclear mit claim_generator, Erkennung auch mit nur 64 KB Anfang, Robustheit bei Abschneiden. Lizenz/Attribution liegt bei, Fixtures nicht im Web-Build (geprüft). 7 Tests.
- [x] 2026-11-26 T4c "Alle herunterladen" als ZIP (eigener ZIP-Writer ohne Kompression, UTF-8-Namen, Dopplungen nummeriert). 3 Tests, Python-zipfile als Gegenprobe.
- [x] 2026-11-26 T4b Label-Generator bettet beim Export XMP mit IPTC `DigitalSourceType` ein (JPEG APP1, PNG iTXt, WebP VP8X + XMP), Auswahl KI-generiert / Montage / nicht einbetten. Modul `packages/detect/src/embed.ts`, 9 Roundtrip-Tests.
- [x] 2026-11-26 T5 Cloudflare-Free-Limits recherchiert und mit Folgen für T6/T7 in `docs/02-mvp.md` dokumentiert.
- [x] 2026-11-26 T4 KI-Label-Generator unter `/tools/ki-label-generator/`: 4 Vorlagen + eigener Text, 4 Positionen, 3 Größen, Hell/Dunkel, Deckkraft, bis 20 Bilder, Download einzeln/alle, Metadaten-Einschätzung via `packages/detect` im Browser. 10 neue Tests (apps/web).
- [x] 2026-11-26 T3b Landingpage hell (Weiß/#F7F9F9, Teal sparsam), Trust-Leiste nur mit wahren Aussagen, Rechtsbezug mit EUR-Lex-Link + Stand-Datum, Impressum/Datenschutz mit Entwurfsdaten (Freigabe B4 offen).
- [x] 2026-11-26 T3 Landingpage (Hero, Problem, Lösung, Free Tools, Warteliste als Mock, Impressum/Datenschutz als Entwurf), Inter selbst gehostet.
- [x] 2026-11-26 T2 `packages/detect`: C2PA, IPTC DigitalSourceType, XMP/EXIF-Generator-Tags, PNG-Textchunks. 13 Fixtures, 42 Tests.
- [x] 2026-11-26 T1 Monorepo (pnpm workspaces, Astro, Hono, Vitest, Prettier), CI-Workflow mit `wrangler deploy --dry-run`.
- [x] 2026-11-26 B1 Cloudflare Worker `dob-one` mit Repo verbunden, Auto-Deploy aus main läuft.
- [x] 2026-11-26 Ideen-Shortlist, Entscheidung für Idee 1, MVP-Spec
