# Klarbild im Browser testen (B8)

WordPress Playground startet ein komplettes WordPress im Browser. Nichts installieren, kein Konto, nichts wird gespeichert (Tab zu = weg). Kostenlos, offizielles Projekt von WordPress.org.

## Start (ein Klick)

https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/CediStinson/dob-one/main/docs/playground/klarbild.json

Der Aufbau dauert etwa 30 bis 60 Sekunden. Danach bist du als Admin angemeldet und siehst die Mediathek.

Was der Blueprint (`klarbild.json`) erledigt:

1. WordPress auf Deutsch, PHP 8.3, aktuelle WordPress-Version.
2. Klarbild direkt aus dem `main`-Branch installieren und aktivieren (gleicher Stand wie das Plugin-ZIP, plus Tests und Build-Werkzeuge), deutsche Übersetzung kompilieren.
3. Zwei Demo-Bilder wie ein normaler Upload in die Mediathek holen: `ki-demo.jpg` (KI-Hinweis in den Metadaten) und `foto-demo.jpg` (ohne).
4. Beitrag "Klarbild Test" mit beiden Bildern anlegen, KI-Bild als Beitragsbild.

Klappt der Start nicht (Fehlermeldung beim Aufbau): Plugin-ZIP aus GitHub > Actions > letzter CI-Lauf auf main > Artifacts > `klarbild-plugin-zip` holen und in Playground unter Plugins > Installieren > Plugin hochladen einspielen. Fehlermeldung bitte als Screenshot ins Repo oder an Claude.

## Prüfliste (10 Minuten)

Häkchen setzen, Auffälligkeiten mit Screenshot notieren.

1. **Mediathek** (Startseite nach dem Aufbau): Spalte "KI" zeigt beim Sonnenuntergang "KI-generiert", beim grünen Foto "Kein KI-Hinweis". Oberfläche auf Deutsch.
2. **Filter** über der Liste ("KI-Status: alle"): Auswahl "KI-generiert" zeigt nur den Sonnenuntergang.
3. **Sammelaktion**: Foto markieren, "Als KI-generiert markieren" wählen. Status ändert sich, Hinweis erscheint. Darunter steht "von Hand gesetzt". Danach mit "KI-Status: zurück auf automatisch" zurücksetzen.
4. **Anhang-Details** (Bild anklicken, auch in der Rasteransicht): Auswahlfeld für den Status vorhanden und speicherbar.
5. **Beitrag** ansehen: Adresse `/?name=klarbild-test` an die Playground-Adresse hängen oder unter Beiträge > "Klarbild Test" > Ansehen. Label "KI" auf dem Sonnenuntergang und auf dem Beitragsbild, kein Label auf dem Foto.
6. **Einstellungen** (Einstellungen > Klarbild): Ecke und Farbe ändern, Alt-Text-Zusatz einschalten (standardmäßig aus). Beitrag neu laden: Label folgt, Rechtsklick > Untersuchen zeigt "KI-generiert" im Alt-Text.
7. **Log** (Medien > Klarbild-Protokoll): Einträge für Erkennung, IPTC-Schreiben und die Sammelaktion aus Schritt 3. CSV-Export lädt eine Datei, die sich in Excel öffnen lässt.
8. **Sie-Form**: Einstellungen > Allgemein > Sprache "Deutsch (Sie)" wählen, Klarbild-Seiten sprechen dann mit "Sie".
9. **Block-Editor**: neuen Beitrag anlegen, ein eigenes Bild hochladen. Kein Fehler, Status erscheint danach in der Mediathek.

## Screenshots für wordpress.org

Breite ca. 1280 px, PNG, ohne Browser-Rand. Dateinamen genau so, Ablage in `docs/playground/screenshots/` (oder an Claude schicken):

| Datei              | Inhalt                                             |
| ------------------ | -------------------------------------------------- |
| `screenshot-1.png` | Beitrag mit Label "KI" auf dem KI-Bild (Schritt 5) |
| `screenshot-2.png` | Mediathek mit Spalte und Filter (Schritt 1 und 2)  |
| `screenshot-3.png` | Einstellungsseite (Schritt 6)                      |
| `screenshot-4.png` | Klarbild-Protokoll mit Einträgen (Schritt 7)       |

Für die Einreichung bitte die englische Oberfläche (Einstellungen > Allgemein > Sprache "English (United States)"), weil die Plugin-Seite auf wordpress.org englisch ist. Claude ergänzt danach den Abschnitt "Screenshots" in `readme.txt` und setzt "Tested up to" auf die WordPress-Version, die Playground anzeigt (Dashboard > Aktualisierungen).

## Demo-Bilder neu erzeugen

`python3 docs/playground/make_images.py` (Pillow). Selbst gezeichnete Flächen, frei von Rechten. `apps/klarbild/tests/PlaygroundTest.php` prüft Blueprint, Dateien und das Ergebnis der Erkennung.
