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

## Regeln
- Deutsch in Kommentaren und Commit-Nachrichten, Englisch (en_US) auf der Seite.
- Keine Geheimnisse ins Repo.
- Änderungen auf dem Server nur nach Knuts Freigabe; vorher Sicherung der Datei (`.bak-JJJJMMTT-…`).
