# parkin.social

Code und Inhalte für parkin.social, die englische Ausgabe von ParkiWissen (WordPress, Blocksy Child, Novamira).

## Aufbau
- `novamira-sandbox/` Dateien, die auf dem Server unter `wp-content/novamira-sandbox/` liegen. Novamira lädt sie dort wie ein Plugin.
- `inhalte/` Seiteninhalte als Gutenberg-Markup, die per Novamira in Seiten eingesetzt werden.

## Research & Studies
- `novamira-sandbox/parkin-social-forschung.php`: Inhaltstypen `ps_study` (/research/trials/) und `ps_paper` (/research/publications/), Block `parkinsocial/studien` (Liste mit Suche und Filtern), Block `parkinsocial/research-review` (Übersicht), wöchentlicher Abgleich mit parkiwissen.de.
- Quelle: `https://parkiwissen.de/wp-json/pw/v1/forschung-export` (Code im Repo `parkinet/parkiwissen-forschung`). Änderbar über die Option `psf_quelle`.
- Takt: Montag 05:40 Abgleich (`psf_woechentlich`), 06:10 Übersicht (`psr_woechentlich`). Fällt ein Lauf aus, holt der nächste Seitenaufruf ihn nach (älter als 9 Tage).
- Nie löschen: Was die Quelle nicht mehr liefert, wird Entwurf (`ps_removed` mit Datum). Liefert die Quelle weniger als 80 % des Bestands, wird nichts zurückgezogen.
- Suchanfragen werden nicht gespeichert oder protokolliert.

## Startseite „Hauseingang“ (Redesign, Stand 31.12.2026, noch nicht live)
- `plugin/module/parkin-social-porch.php`: neun dynamische Blöcke `parkinsocial/porch-*` und das Muster „Startseite Hauseingang“. Zielort: Plugin `parkin-social-funktionen/module/` samt Ordner `porch/`.
- Zahlen, Videos und Studien kommen live aus der Datenbank. Alltagsthemen sehen Besucher erst, wenn es Artikel in der Kategorie `everyday-life` gibt.
- `/research/trials/?country=us` zeigt nur Studien mit Standort in den USA.
- `porch/teile/` und `porch/css/porch.css` erzeugt `werkzeug/porch-teile.py` aus dem Entwurf.
- Prüfen ohne WordPress: `php tests/porch-vorschau.php > seite.html` (mit `gast` als Besucher, mit `schief` bei ungleichen Zahlen).
- Schriften: Aleo und Atkinson Hyperlegible Next, SIL Open Font License, lokal eingebunden.

## CalmPark (Atemübungen, Redesign, seit 31.12.2026 für alle Besucher live)
- `plugin/module/parkin-social-calmpark.php` und Ordner `calmpark/`: Block `parkinsocial/calmpark`, eigene Vorlage für die Seite und ein Fenster über der aktuellen Seite.
- Das Fenster greift bei jedem normalen Link auf `/breathing-exercises/`. Es lädt erst beim Öffnen nach; ohne JavaScript oder bei einem Ladefehler führt der Link zur Seite. Links mit Sprungziel (`#research`) führen immer zur Seite.
- Auf der Website steht der Schalter auf `live`; zurück zur alten Fassung: `aus` und Cache leeren.
- Schalter: Option `ps_calmpark_modus` = `vorschau` (Standard), `live` oder `aus`. In der Vorschau sehen Angemeldete mit Bearbeitungsrecht nach `/?calmpark=1` die neue Fassung, `/?calmpark=0` schaltet zurück.
- `calmpark/seite.html` ist der Inhalt der Seite, `calmpark/fenster.html` der des Fensters. Texte in beiden gleich halten.
- Gespeichert und gesendet wird nichts. Rhythmen und Dauer stammen aus dem Plugin `calmpark-breathing` 1.1.0.
- Schriften kommen aus `porch/fonts/`.
- Prüfen ohne WordPress: `node tests/calmpark-fenster.mjs [Ordner für Aufnahmen]` (braucht Playwright).

## DesignSet „Hauseingang“ (Farben, Schriften, Knöpfe in Blocksy, seit 31.12.2026)
- Beschreibung des ganzen Designs: https://claude.ai/artifact/UouszndLL6FLwaYgunbbkf
- `plugin/module/parkin-social-designset.php` macht Aleo und Atkinson Hyperlegible Next im Customizer und im Block-Editor wählbar, vom eigenen Server.
- `werkzeug/blocksy-einstellungen.json` enthält die Blocksy-Einstellungen. Beide Gruppen sind eingespielt, „grundschrift“ nach Knuts Ja am 31.12.2026 (Option `ps_designset_grundschrift` = `an`).
- Nur die Grundschrift zurück: Option `ps_sicherung_blocksy_20261231_grundschrift` in `theme_mods_blocksy-child` schreiben, `ps_designset_grundschrift` löschen, danach CSS und Cache wie unten erneuern.
- Zurück: Option `ps_sicherung_blocksy_20261231` in `theme_mods_blocksy-child` schreiben, `do_action('blocksy:dynamic-css:refresh-caches')` in einem eigenen Aufruf, WP Super Cache leeren.

## Logo „Das p am Handlauf“ (seit 31.12.2026 live für alle Besucher)
- `plugin/module/parkin-social-logo.php` und Ordner `logo/`: Kopf, Fuß, Website-Icon, Browserfarbe, Teilen-Bild der Startseite.
- Schalter: Option `ps_logo_modus` = `vorschau` (Standard), `live` oder `aus`. In der Vorschau sehen Angemeldete mit Bearbeitungsrecht nach `/?logo=1` das neue Logo, `/?logo=0` schaltet zurück.
- Steht auf dem Server auf `live`. Zurück: Option auf `aus`, dann WP Super Cache leeren. Sicherung des Kopf-Moduls: `parkin-social-porch-rahmen.php.bak-20261231-logo`.
- Gespeicherte Einstellungen bleiben unverändert, das Modul filtert nur die Ausgabe. Das Logo im Kopf kommt über den Filter `pspr_logo` aus `parkin-social-porch-rahmen.php`.
- Der ausgeblendete Blocksy-Kopf liefert ebenfalls das neue Logo (`logo-farbe.png`), weil die Console es dort täglich ausliest.
- Prüfen ohne WordPress: `php tests/logo-kopf-fuss.php`. Prüfsummen: `werkzeug/logo-dateien.md5`.
- Schrift im Logo: Aleo (SIL Open Font License), in Pfade umgewandelt.

## Teilen-Bilder „Hauseingang“ (seit 2.1.2027)
- `plugin/module/parkin-social-teilenbild-haus.php` und Ordner `teilenbild/`: ergänzt die Anfrage an den Bilddienst (api.parkiwissen.de, Aufbau `haus`) um Farben aus der Blocksy-Palette, Logo und Bild.
- Schalter: Option `ps_teilenbild_haus` = `aus` (Standard) oder `live`. Erst auf `live` stellen, wenn der Bilddienst den Aufbau `haus` kennt.
- Ändern sich Palette oder Logo, erneuert das Modul alle Teilen-Bilder von selbst, höchstens 8 alle 10 Minuten.
- Zurück: `pstb_zurueck( $id )` stellt das vorige Bild eines Beitrags wieder her (Meta `ps_teilenbild_alt`). Dafür zuerst den Schalter auf `aus` stellen.
- Stand: `/wp-json/parkinsocial/v1/teilenbilder-stand` nennt nur Zahlen. Prüfsummen: `werkzeug/teilenbild-dateien.md5`.

## Regeln
- Deutsch in Kommentaren und Commit-Nachrichten, Englisch (en_US) auf der Seite.
- Keine Geheimnisse ins Repo.
- Änderungen auf dem Server nur nach Knuts Freigabe; vorher Sicherung der Datei (`.bak-JJJJMMTT-…`).
