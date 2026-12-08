# AGENTS.md – Regeln für Beiträge (Menschen und KI)

Zweig **`5.x`**: Quickbar für **REDAXO 5** (5.18 und neuer, PHP 8.2 und neuer). Die Version für REDAXO 6 liegt im Zweig
`main`; Änderungen an Funktionen möglichst in beiden Zweigen nachziehen.

**quickbar** ist die Befehlspalette (⌘K / Strg+K) für das Backend: Live-Suche über Seiten, Struktur, Medien, Snippets,
YForm und Benutzer, Befehle, Favoriten, Strukturbaum, Medienpool- und Linkmap-Suche – immer nur nach den Rechten des
Benutzers. YForm, yrewrite, Snippets und das Plugin Arbeitsversion sind optional. Läuft neben quick_navigation.

## Aufbau

- `package.yml`, `boot.php` (Recht `quickbar[]`, `QuickbarAddon::boot()`), `install.php` (Favoriten aus
  quick_navigation übernehmen).
- `lib/` (Namespace `Klxm\Quickbar\`, Autoload durch REDAXO): `QuickbarAddon` (Boot, Quellen anmelden, Kopfleiste per
  `META_NAVI`, API-Funktionen), `Quickbar` (`register()`, `unregister()`, Suche, EP `QUICKBAR_PROVIDERS`), `Provider`
  (Interface), `Query`, `Item`, `Action`, `Favorites`, `StructureTree`.
- `lib/Provider/` eingebaute Quellen (`pages`, `structure`, `workversion`, `media`, `users`, `favorites`),
  `lib/Command/CommandProvider` (`>`, EP `QUICKBAR_COMMANDS`), `lib/Snippets/` (nur mit Snippets), `lib/YForm/` (nur mit
  YForm, Guard über `YFormTables::available()`), `lib/Media/`, `lib/Linkmap/`, `lib/Domain/` (yrewrite, EP
  `QUICKBAR_DOMAINS`).
- API-Funktionen (`rex_api_function`): `quickbar`, `quickbar_favorite`, `quickbar_tree`, `quickbar_media`,
  `quickbar_linkmap`.
- `assets/quickbar.js`, `quickbar.css`, `media-search.js` (direkt gepflegt, kein Build-Schritt); `lang/`; `tests/`.

## Regeln

- Nur PHP 8.2: keine typisierten Klassenkonstanten, kein `#[Override]`, kein `new Foo()->bar()`, keine Property-Hooks.
- Nur API von REDAXO 5 (`rex_*`); optionale AddOns nur hinter `class_exists`/`isAvailable()`.
- **Jede Quelle prüft selbst die Rechte** (`$query->user`) und liefert nur, was der Benutzer öffnen darf.
- Texte nur über `lang/de_de.lang` und `lang/en_gb.lang` (beide pflegen, Schlüssel mit `quickbar_`).
- Code-Kommentare und Commit-Texte englisch; `CHANGELOG.md` und Doku deutsch (`README.md` ist die englische Fassung
  von `README.de.md`, beide gleich halten).
- Backend hell und dunkel (`body.rex-theme-dark`, `prefers-color-scheme`) und schmal prüfen; barrierefrei (ARIA, axe).
- CSP: keine Inline-Skripte, keine Inline-Styles oder -Handler; Assets über `rex_view::addCssFile/addJsFile`.
- Paketnamen nie umbenennen, veröffentlichte Tags nie verschieben; Versionen `1.0.0-betaN`.
- Keine Geheimnisse oder Kundendaten in Repo, Tests und Commits.

## Prüfen vor dem Commit

- `php -l` auf geänderte PHP-Dateien (mit PHP 8.2 und der neuesten PHP-Version, ohne Deprecations).
- Unit-Tests ohne REDAXO: `composer install && vendor/bin/phpunit`.
- In einer REDAXO-5-Installation: Palette, Baum, Favoriten, YForm, Medienpool und Linkmap mit Admin und mit einem
  eingeschränkten Benutzer.
- Eintrag in `CHANGELOG.md`, beide README nachziehen.
