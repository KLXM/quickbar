---
name: quickbar-quelle
description: Eigene Suchquelle für die Quickbar-Befehlspalette anlegen (Provider mit #[AsQuickbarProvider]), etwa für Datensätze eines AddOns oder Projekts. Verwenden, wenn eigene Inhalte über ⌘K / Strg+K auffindbar sein sollen.
---

# Eigene Quelle für die Befehlspalette

Eine Quelle ist eine Gruppe in der Ergebnisliste. Die Klasse implementiert `Klxm\Quickbar\Provider`, trägt
`#[AsQuickbarProvider]` und wird von der `ClassDiscovery` des Cores gefunden (Projekt `src/` oder AddOn). Konstruktor ohne
Pflichtargumente.

## Schritte

1. **Schlüssel, Priorität, Kürzel wählen.** Belegte Prioritäten: Favoriten 110, Seiten 100, Befehle 95,
   Unveröffentlicht 92, Struktur 90, Medien 80, YForm 60, Benutzer 50. Belegte Kürzel: `f`, `p`, `>`, `w`, `a`,
   `m`, `y`, `u`. Gleicher `key` mit höherer Priorität ersetzt eine vorhandene Quelle.
2. **Klasse anlegen**, z. B. `src/Quickbar/NewsProvider.php`:

```php
<?php

namespace Project\Quickbar;

use Klxm\Quickbar\Action;
use Klxm\Quickbar\AsQuickbarProvider;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Translation\I18n;

#[AsQuickbarProvider('news', priority: 40, prefix: 'n')]
final class NewsProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return I18n::msg('project_quickbar_news');
    }

    public function search(Query $query): iterable
    {
        // Rechte zuerst: nur liefern, was $query->user öffnen darf
        if ($query->isEmpty() || !$query->user->hasPerm('news[]')) {
            return;
        }

        foreach (News::query()->where('title', $query->like(), 'LIKE')->find() as $news) {
            $score = $query->score($news->title, $news->teaser);
            if (0 === $score) {
                continue;
            }

            yield new Item(
                title: $news->title,
                url: Url::backendPage('news', ['func' => 'edit', 'id' => $news->id]),
                meta: $news->date->format('d.m.Y'),
                icon: 'rex-icon fa-newspaper',
                badge: $news->online ? null : 'offline',
                actions: [new Action(I18n::msg('project_quickbar_view'), $news->getUrl(), 'rex-icon rex-icon-external-link', external: true)],
                score: $score,
            );
        }
    }
}
```

   `News` steht für die eigene Datenklasse (z. B. ein YForm-Dataset).
3. **Texte** in `lang/de_de.lang` und `lang/en_gb.lang` des Projekts bzw. AddOns.
4. **Leere Eingabe:** `$query->isEmpty()` – entweder nichts liefern oder Vorschläge („zuletzt bearbeitet“, Label
   dann abhängig von `$query`). `$query->scoped` ist wahr, wenn per Kürzel gesucht wird (Limit dann 30 statt 6).
5. **Ohne Attribut** (z. B. abhängig von Konfiguration) im `boot()` des eigenen AddOns:
   `Quickbar::register('news', new NewsProvider(), priority: 40, prefix: 'n');` –
   `Quickbar::unregister('users');` schaltet eine eingebaute Quelle ab.
6. **Cache leeren:** `php bin/console cache:clear`.

## Prüfen

- `php -l` auf die neue Datei.
- Palette öffnen (⌘K / Strg+K): Gruppe erscheint, `n: suchwort` sucht nur in der Quelle.
- Mit einem Benutzer **ohne** das Recht prüfen: die Gruppe bleibt leer. Wirft die Quelle eine Exception, fehlt nur
  ihre Gruppe (im Entwicklungsmodus mit Fehlermeldung).
- Im AddOn mit Tests: Rechtefall nach dem Muster von `tests/Integration/PermissionTest.php` ergänzen.
