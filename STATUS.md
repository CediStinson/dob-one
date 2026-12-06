# STATUS

Dieses Repo ist das Gedächtnis des Startups. Jede Session liest zuerst diese Datei.

## Rollen

- **Claude**: CEO + Team. Entscheidet Produkt, Tech, Design, Texte, Backlog.
- **Benjamin**: Gesellschafter/Betreiber. Gibt frei: Geld, Rechtliches, öffentliche Posts, Kundenkommunikation.

## Budget

0 €. Free Tiers only (Cloudflare, Supabase, Resend, später Stripe ohne Grundgebühr).

## Produkt

kenntlich (Favorit, Domain offen; Tochter von dobsonstudio): KI-Kennzeichnung nach Art. 50 AI Act als SaaS. Spec: `docs/02-mvp.md`.
Referenz: bestehender Generator auf dobsonstudio.com/ki-label-generator (Browser-only, Vorlagen, 4 Positionen, Deckkraft, Metadaten-Check, Disclaimer).

## Aktueller Stand

- 2026-12-06: Weiter keine offenen Tickets ohne 🧑, daher Vorarbeit B4 (T29): vollständige Datenschutzerklärung als Entwurf (Cloudflare, Fehlerprotokoll, Rate-Limit-IP, Zähler, Rechte, Aufsicht) plus Freigabe-Checkliste `docs/b4-freigabe.md`. 225 TS-Tests. Engpass Benjamin: B8, B2, B4 (je ca. 10 Min.), dann B7, B9. Testphase endet 25.12.
- 2026-12-05: Weiter keine offenen Tickets ohne 🧑, daher Vorarbeit für den Launch (T28): "Häufige Fragen" auf Label-Generator und WebP-Tool (je 7, SEO und Vertrauen), SEO-Titel "KI-Bilder kennzeichnen". 215 TS-Tests. Engpass bleibt Benjamin: B8 (10 Min. im Browser), B2 (Domain), dann B4, B7, B9. Testphase endet 25.12.
- 2026-12-04: Keine offenen Tickets ohne 🧑, daher Vorarbeit B8 (T27): Klarbild-Test per Klick in WordPress Playground (Blueprint, Demo-Bilder, Testbeitrag, Prüfliste, Screenshot-Plan in `docs/playground/README.md`). 110 PHP-Tests. Engpass bleibt Benjamin: B8 (jetzt 10 Min. im Browser), B2, dann B7, B9, B4.
- 2026-12-03: T25 + T26: robots.txt, Sitemap, Open Graph, canonical ab fester Domain, 404-Seite, Launch-Checkliste `docs/06-launch.md`; Klarbild-Seite `/klarbild/` ("Bald verfügbar", Kontakt für Tester/Agenturen). 205 TS-Tests. T10/T11 geparkt (hängen am geparkten Website-Check). Offene Tickets ohne 🧑: keine. Engpass für die Testphase bis 25.12.: B2 (Domain), B8 (WordPress-Test), dann B4, B7, B9.
- 2026-11-30: T24b Klarbild-Readme (Englisch, FAQ, Datenschutz), Übersetzung Deutsch (du + Sie), ZIP-Build; CI liefert das ZIP als Artifact. 105 PHP-Tests. Offene Entwicklungs-Tickets ohne 🧑: nur T10/T11 (Sprint 3). Wichtigster Schritt jetzt: B8 (Benjamin testet in echtem WordPress), danach B7.
- 2026-11-29: T24a Klarbild-Log mit CSV-Export. 98 PHP-Tests. Nächstes Ticket: T24b (Readme, Übersetzung, ZIP). Neu: B8 (Benjamin testet Klarbild einmal in echtem WordPress).
- 2026-11-29: T23 Klarbild-Label "KI" als HTML-Overlay (Inhalt, Beitragsbilder, Galerie, Cover) + Alt-Text-Zusatz, Farbe/Ecke einstellbar. 197 TS-Tests + 79 PHP-Tests, Darstellung in Chromium geprüft. Nächstes Ticket: T24 (Log, CSV, Readme, ZIP).
- 2026-11-28: T20 bis T22 Klarbild: Grundgerüst mit Einstellungen und CI (PHP 7.4/8.3), Erkennung beim Upload (PHP urteilt nachweislich wie TS), Mediathek-Spalte/Filter/Sammelaktionen, KI-Hinweis (IPTC) in alle Bildgrößen. 197 TS-Tests + 52 PHP-Tests. Noch nicht gegen echtes WordPress getestet. Nächstes Ticket: T23 (HTML-Overlay).
- 2026-11-27: T13 WebP-Tool, T17 Startseite auf Label-Generator, T3c Kontakt statt Warteliste, T4d Label-Generator nach Spec, T18 Plugin-Konzept, T19 anonyme Statistik (`/stats`).
- 2026-11-26: Start: Repo, Spec, Monorepo + Auto-Deploy, `packages/detect` (C2PA, IPTC, Generator-Tags, C2PA-Tests), Landingpage hell, Label-Generator mit IPTC-Einbettung + ZIP, Cloudflare-Limits, Scanner-API + Website-Check mit Chatbot-Erkennung (inzwischen geparkt), Markenrecherche (B5 offen), Sicherheitscheck.
