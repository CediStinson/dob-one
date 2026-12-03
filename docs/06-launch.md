# Launch-Checkliste (Stand 03.12.2026)

Ziel der Testphase (bis 25.12.2026): Tools auf eigener Domain, bei Google eingereicht. Diese Liste sagt, wer was in welcher Reihenfolge macht.

## Was schon fertig ist (T25)

- `/robots.txt` und `/sitemap.xml` erzeugt der Worker (`apps/scanner/src/seo.ts`). Solange die Domain offen ist, stehen darin die aufgerufene Adresse (z. B. workers.dev), danach die feste Domain.
- Seitenliste und Launch-Schalter an einer Stelle: `apps/web/src/site.ts` (`PRELAUNCH`, `SITE_ORIGIN`, `SITE_PAGES`). Ein Test prüft, dass jede indexierbare Seite in der Sitemap steht und jede noindex-Seite nicht.
- Meta-Tags: `og:title`, `og:description`, `og:locale` usw. auf jeder Seite. `canonical` und `og:url` erscheinen automatisch, sobald `SITE_ORIGIN` gesetzt ist (nicht auf noindex-Seiten).
- Eigene 404-Seite (`noindex`, Status 404, Link zum Label-Generator).

## Reihenfolge zum Start

1. 🧑 **B2** Domain kaufen (kenntlich.eu, Fallback kenntlich.app).
2. 🧑 Domain im Cloudflare-Dashboard mit dem Worker verbinden: Workers & Pages > `dob-one` > Settings > Domains & Routes > Add > Custom domain > `kenntlich.eu` (und `www.kenntlich.eu` als Weiterleitung, falls gewünscht). Kostenlos.
3. Claude: `SITE_ORIGIN = "https://kenntlich.eu"` in `apps/web/src/site.ts` eintragen, Impressum/Datenschutz/Kontakt auf die Domain prüfen, `Plugin URI: https://kenntlich.eu/klarbild/` in `apps/klarbild/klarbild.php` ergänzen, deployen.
4. 🧑 **B4** Impressum und Datenschutz freigeben.
5. Claude: `PRELAUNCH = false` setzen (der Test verhindert das ohne `SITE_ORIGIN`), deployen. Ab jetzt indexierbar.
6. 🧑 **B9** Google Search Console (kostenlos, 10 Min.):
   - search.google.com/search-console > Property hinzufügen > Typ "Domain" > `kenntlich.eu`.
   - Den angezeigten TXT-Eintrag im Cloudflare-Dashboard unter DNS > Records als Typ TXT, Name `@` anlegen, dann "Bestätigen".
   - Links "Sitemaps" > `https://kenntlich.eu/sitemap.xml` einreichen.
   - Optional "URL-Prüfung" für Startseite und Label-Generator > "Indexierung beantragen".
7. Optional, später: workers.dev-Adresse im Worker abschalten (Settings > Domains & Routes), sobald die Domain läuft. Bis dahin verhindert `canonical` doppelte Einträge.

## Danach messen

`/stats` (Passwort B6) zeigt Aufrufe und Exporte pro Tag. Entscheidung am 25.12. nach den Kriterien in `docs/02-mvp.md` > Ziel und Abbruchkriterien.
