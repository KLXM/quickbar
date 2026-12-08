@AGENTS.md

# quickbar (REDAXO 5) – Orientierung für Claude Code

- Einstieg: `lib/QuickbarAddon.php` (was im Backend eingebunden wird, welche Quellen), `lib/Quickbar.php` (Quellen
  sammeln, suchen, sortieren), `lib/SearchApi.php` (Endpunkt der Palette), `assets/quickbar.js` (Palette, Baum,
  Favoriten).
- Doku: `README.de.md` – „Befehlspalette“, „Rechte“, „Eigene Quellen“, „Domains“, „Unterschiede zur Version für
  REDAXO 6“; `README.md` ist die englische Fassung.
- Vorlagen für neue Quellen: `lib/Provider/UserProvider.php` (klein), `lib/Snippets/SnippetsProvider.php` (Rechte eines
  fremden AddOns), `lib/Provider/StructureProvider.php` (mit Vorschlägen bei leerer Eingabe).
- Lokale Testinstallation: ein REDAXO 5 mit Datenbank, AddOn nach `redaxo/src/addons/quickbar`; nach Änderungen an
  Assets neu installieren oder `assets/` nach `assets/addons/quickbar/` kopieren.
- Skill: `quickbar-quelle` – eigene Suchquelle für die Palette anlegen.
