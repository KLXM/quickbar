# Changelog

Version für REDAXO 5 (Zweig `5.x`). Die Version für REDAXO 6 steht im Zweig `main`.

## 1.0.0-beta1 – unveröffentlicht

Erste Version für REDAXO 5.18 und neuer (PHP 8.2 und neuer), portiert von Quickbar 1.0.0-beta.8 für REDAXO 6.

- Befehlspalette (⌘K / Strg+K) mit Seiten, Struktur, Medien, YForm, Benutzern, Befehlen, Favoriten und – mit dem Plugin
  Arbeitsversion – unveröffentlichten Änderungen; Strukturbaum, YForm-Tabellen und Favoriten in der Kopfleiste
  (`META_NAVI`), hell, dunkel und in der schmalen Ansicht.
- **Neue Quelle Snippets** (`s:`): Übersetzungen nach Schlüssel und Text, Titel in der Backendsprache, Treffer öffnet
  die gefilterten Übersetzungen; Snippets nach Schlüssel, Titel, Beschreibung und Inhalt – mit den Rechten des AddOns
  Snippets.
- Recht `quickbar[]`; geladen nur für angemeldete Benutzer mit Recht bzw. Admins, nicht bei der Zwei-Faktor-Prüfung.
- Quellen über `Quickbar::register()` und den Extension Point `QUICKBAR_PROVIDERS`; Befehle und Domains über
  `QUICKBAR_COMMANDS` und `QUICKBAR_DOMAINS`; yrewrite-Domains eingebaut.
- Medienpool (Fenster): Live-Suche, Sortierung, Blättern, Übernehmen für Medienfelder und Medienlisten – aus, solange
  quick_navigation für den Benutzer aktiv ist. Linkmap: Suchfeld mit Übernehmen.
- Bei der Installation werden die Favoriten aus quick_navigation übernommen (für Benutzer ohne Quickbar-Favoriten).
- Nicht enthalten: „Meine Einstellungen“ (Farben, Schriftgröße, Schaltflächen nach Bedeutung).
