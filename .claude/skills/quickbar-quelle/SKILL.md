---
name: quickbar-quelle
description: Eigene Suchquelle für die Quickbar-Befehlspalette in REDAXO 5 anlegen (Provider, angemeldet mit Quickbar::register()), etwa für Datensätze eines AddOns oder Projekts. Verwenden, wenn eigene Inhalte über ⌘K / Strg+K auffindbar sein sollen.
---

# Eigene Quelle für die Befehlspalette (REDAXO 5)

Eine Quelle ist eine Gruppe in der Ergebnisliste. Die Klasse implementiert `Klxm\Quickbar\Provider` und wird im
`boot.php` des eigenen AddOns (oder des project-AddOns) mit `Quickbar::register()` angemeldet. Konstruktor ohne
Pflichtargumente, wenn der Klassenname übergeben wird.

## Schritte

1. **Schlüssel, Priorität, Kürzel wählen.** Belegte Prioritäten: Favoriten 110, Seiten 100, Befehle 95,
   Unveröffentlicht 92, Struktur 90, Medien 80, Snippets 70, YForm 60, Benutzer 50. Belegte Kürzel: `f`, `p`, `>`,
   `w`, `a`, `m`, `s`, `y`, `u`. Gleicher `key` ersetzt eine vorhandene Quelle.
2. **Klasse anlegen**, z. B. `lib/NewsQuickbarProvider.php` im eigenen AddOn:

```php
<?php

use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;

final class NewsQuickbarProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('project_quickbar_news');
    }

    public function search(Query $query): iterable
    {
        // Rechte zuerst: nur liefern, was $query->user öffnen darf
        if ($query->isEmpty() || !$query->user->hasPerm('news[]')) {
            return;
        }

        $rows = rex_sql::factory()->getArray(
            'SELECT id, title, teaser, online FROM ' . rex::getTable('news') . ' WHERE title LIKE ? LIMIT 50',
            [$query->like()],
        );
        foreach ($rows as $row) {
            $score = $query->score((string) $row['title'], (string) $row['teaser']);
            if (0 === $score) {
                continue;
            }

            yield new Item(
                title: (string) $row['title'],
                url: rex_url::backendPage('news', ['func' => 'edit', 'id' => $row['id']], false),
                icon: 'rex-icon fa-newspaper-o',
                badge: $row['online'] ? null : 'offline',
                score: $score,
            );
        }
    }
}
```

3. **Anmelden** im `boot.php`:

```php
if (rex::isBackend() && rex_addon::get('quickbar')->isAvailable()) {
    Klxm\Quickbar\Quickbar::register('news', NewsQuickbarProvider::class, priority: 40, prefix: 'n');
}
```

   `Quickbar::unregister('users');` schaltet eine eingebaute Quelle ab. Abhängig von der Konfiguration erst kurz vor
   der Suche anmelden: Extension Point `QUICKBAR_PROVIDERS`.
4. **Texte** in `lang/de_de.lang` und `lang/en_gb.lang` des Projekts bzw. AddOns.
5. **Leere Eingabe:** `$query->isEmpty()` – entweder nichts liefern oder Vorschläge („zuletzt bearbeitet“).
   `$query->scoped` ist wahr, wenn per Kürzel gesucht wird (Limit dann 30 statt 6).
6. **Adressen** immer mit `rex_url::backendPage(..., false)` (unescaped, die Palette liefert JSON).

## Prüfen

- `php -l` auf die neue Datei.
- Palette öffnen (⌘K / Strg+K): Gruppe erscheint, `n: suchwort` sucht nur in der Quelle.
- Mit einem Benutzer **ohne** das Recht prüfen: die Gruppe bleibt leer. Wirft die Quelle eine Exception, fehlt nur
  ihre Gruppe (im Debug-Modus mit Fehlermeldung).
