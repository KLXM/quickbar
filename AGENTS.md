# AGENTS.md – Regeln für Beiträge (Menschen und KI)

**klxm/quickbar** ist die Befehlspalette (⌘K / Strg+K) für das Backend von REDAXO 6: Live-Suche über Seiten, Struktur,
Medien, YForm und Benutzer, Befehle, Favoriten, Strukturbaum, Medienpool- und Linkmap-Suche – immer nur nach den Rechten
des Benutzers. Composer: `klxm/quickbar`, verlangt nur `redaxo/core` ^6; YForm optional. Nachfolger von
quick_navigation (REDAXO 5, bleibt bei Friends Of REDAXO). Unabhängig von fluid; fluid und andere AddOns tragen
Domains über `QuickbarDomains` ein.

## Aufbau

- `src/` (Namespace `Klxm\Quickbar\`): `QuickbarAddon` (Boot, Kopfleiste per `OUTPUT_FILTER`, Übernahme der
  Favoriten aus quick_navigation), `Quickbar` (`register()`, `unregister()`, Suche), `Provider` (Interface),
  `AsQuickbarProvider` (Attribut), `Query`, `Item`, `Action`, `Favorites`, `StructureTree`.
- `src/Provider/` eingebaute Quellen (`pages`, `structure`, `workversion`, `media`, `users`, `favorites`),
  `src/Command/CommandProvider` (`>`), `src/YForm/` (nur mit YForm, Guard über `YFormTables::available()`),
  `src/Media/`, `src/Linkmap/`, `src/Domain/`, `src/ExtensionPoint/` (`QuickbarCommands`, `QuickbarDomains`).
- API-Funktionen: `quickbar`, `quickbar_favorite`, `quickbar_tree`, `quickbar_media`, `quickbar_linkmap`.
- `assets/quickbar.js`, `quickbar.css`, `media-search.js` (direkt gepflegt, kein Build-Schritt); `lang/`; `tests/`.
- Screenshots des README liegen im Zweig `assets`.

## Regeln

- Anmeldung über Attribut-Klassen (`#[AsQuickbarProvider]`, `#[AsApiFunction]`) bzw. Klassen-Extension-Points.
- **Jede Quelle prüft selbst die Rechte** (`$query->user`) und liefert nur, was der Benutzer öffnen darf.
- YForm ist optional: YForm-Klassen nur hinter `class_exists`-Guard (`YFormTables::available()`).
- Texte nur über `lang/de_de.lang` und `lang/en_gb.lang` (beide pflegen); Oberfläche in der Sprache der Redaktion.
- Code-Kommentare und Commit-Texte englisch; `CHANGELOG.md` und Doku deutsch (`README.md` ist die englische Fassung
  von `README.de.md`, beide gleich halten).
- Backend nur mit Komponenten, Tokens und Styles des Cores (hell und dunkel); barrierefrei (ARIA, axe ohne Befunde).
- Quickbar ist ein Werkzeug fürs Backend; Funktionen für Redakteure auf der Website gehören nach fluid.
- CSP: keine Inline-Skripte, keine Inline-Styles oder -Handler.
- Testdateien des Cores (`tests/`, `.tools/fixtures`) nie ändern.
- Paketnamen nie umbenennen, veröffentlichte Tags nie verschieben; neue Version `1.0.0-beta.N`, Release auf
  GitHub mit Text aus `CHANGELOG.md`.
- README mit Screenshots; GitHub-Beschreibung beginnt mit „REDAXO 6 AddOn :: “.
- Keine Geheimnisse oder Kundendaten in Repo, Tests und Commits.

## Prüfen vor dem Commit

- `php -l` auf geänderte PHP-Dateien.
- Tests: Unit-Tests ohne REDAXO; Integrationstests (Rechte aller Quellen, Favoriten) mit
  `REDAXO_BOOTSTRAP=/pfad/.tools/bootstrap.php vendor/bin/phpunit -c phpunit.dist.xml` – legen „qn-test“-Daten an
  und räumen auf. Neue Quelle: Rechtefall in `tests/Integration/PermissionTest.php` ergänzen.
- Eintrag in `CHANGELOG.md`, beide README nachziehen.
