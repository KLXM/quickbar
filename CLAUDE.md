@AGENTS.md

# klxm/quickbar – Orientierung für Claude Code

- Einstieg: `src/QuickbarAddon.php` (was im Backend eingebunden wird), `src/Quickbar.php` (Quellen sammeln, suchen,
  sortieren), `src/SearchApi.php` (Endpunkt der Palette), `assets/quickbar.js` (Palette, Baum, Favoriten).
- Doku: `README.de.md` – „Befehlspalette“, „Rechte“, „Eigene Quellen“, „Domains“, „Technik“, „Tests“; `README.md` ist
  die englische Fassung.
- Vorlagen für neue Quellen: `src/Provider/UserProvider.php` (klein), `src/Provider/StructureProvider.php` (mit
  Vorschlägen bei leerer Eingabe).
- Lokale Testinstallation: ein REDAXO 6 mit Datenbank, AddOn per Composer-Pfad-Repository; nach neuen
  `#[AsQuickbarProvider]`-Klassen `bin/console cache:clear`. Barrierefreiheit mit axe prüfen (hell und dunkel).
- Skill: `quickbar-quelle` – eigene Suchquelle für die Palette anlegen.
