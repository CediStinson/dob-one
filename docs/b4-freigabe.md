# B4: Impressum und Datenschutz freigeben (Stand 06.12.2026)

Ziel: Benjamin braucht für B4 nur noch 10 Minuten. Beide Texte sind fertig als Entwurf und laufen auf der Testadresse unter `/impressum/` und `/datenschutz/`. Claude ist kein Anwalt; das hier ist keine Rechtsberatung. Bei Unsicherheit einen Generator (z. B. e-recht24, kostenlos) zum Abgleich nutzen.

## Bitte entscheiden (Antwort hier eintragen oder Claude sagen)

1. **Betreiber**: "Benjamin Siedler, dobsonstudio" als Anbieter von kenntlich. Passt? ☐ ja ☐ anders: \_\_\_
2. **Telefonnummer** im Impressum (+49 176 …) behalten? ☐ ja ☐ nein, dann reicht E-Mail mit schneller Antwort plus zweiter Kontaktweg (z. B. Kontaktformular, das wir dann bauen müssten). Empfehlung: behalten.
3. **E-Mail**: bis Domain und Postfach stehen `info@dobsonstudio.com`, danach `hallo@kenntlich.eu`? ☐ ja
4. **Cloudflare-AV-Vertrag**: Cloudflare schließt den Auftragsverarbeitungsvertrag (DPA) automatisch mit den Nutzungsbedingungen ab. Bitte einmal im Dashboard unter Manage Account > Configurations > Privacy (o. ä.) nachsehen, ob der DPA angezeigt wird, und abhaken. ☐ gesehen
5. **Workers Logs** (Fehlerprotokoll bei Cloudflare, wenige Tage, im Free-Plan 3 Tage laut Doku): eingeschaltet lassen? Es enthält Adresse und Anfragedaten der `/api/`-Aufrufe. Empfehlung: an lassen, steht so in der Datenschutzerklärung. ☐ an ☐ aus (dann sagt Claude Bescheid und passt Text und `wrangler.jsonc` an)
6. **Kleinunternehmer** (§ 19 UStG, bestätigt 26.11.): keine USt-IdNr. im Impressum. ☐ stimmt weiterhin

## Was Claude nach der Freigabe macht

- Hinweis "Entwurf" auf beiden Seiten entfernen (der Test `apps/web/test/legal.test.ts` verlangt ihn bis dahin, wird dann angepasst).
- Danach Schritt 5 in `docs/06-launch.md` (`PRELAUNCH = false`), sobald auch die Domain (B2) steht.

## Was in der Datenschutzerklärung steht (Kurzfassung)

Verantwortlicher, Hosting Cloudflare (IP, Zeit, Adresse; DPF + Standardvertragsklauseln), Fehlerprotokoll, IP nur kurz im Arbeitsspeicher fürs Rate-Limit, anonyme Tageszähler (alle 3 Ereignisse genannt, Test prüft das gegen den Code), Tools nur im Browser, Website-Check (geparkt, aber erreichbar), E-Mail-Kontakt, keine Cookies/externen Inhalte, Rechte nach Art. 15 bis 21 und 77, zuständige Aufsicht LfDI Baden-Württemberg.
