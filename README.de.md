<p align="right">🌎 <a href="https://github.com/KLXM/quickbar/blob/5.x/README.md">English</a></p>

# Quickbar für REDAXO 5

**Befehlspalette (⌘K / Strg+K) für das Backend von REDAXO 5** – die Portierung von Quickbar für REDAXO 6 (Zweig
[`main`](https://github.com/KLXM/quickbar/tree/main)) auf REDAXO 5.18 und neuer.

Schnell überall hin im Backend: eine **Befehlspalette** mit Live-Suche über Seiten, Struktur, Medien, Snippets,
YForm-Datensätze und Benutzer und mit **Befehlen** (`>`), **Favoriten** je Benutzer, ein **Strukturbaum** mit Suche,
**YForm-Tabellen** mit „+“ für neue Datensätze und eine **Live-Suche im Medienpool und in der Linkmap** – immer nur über
das, was der angemeldete Benutzer auch öffnen darf. Andere AddOns erweitern die Suche um eigene Quellen und tragen ihre
Domains ein.

## Voraussetzungen und Installation

- REDAXO **5.18** oder neuer, PHP **8.2** oder neuer
- optional: YForm 4 oder 5, yrewrite, Snippets, Plugin Arbeitsversion (structure/version)

AddOn nach `redaxo/src/addons/quickbar` legen (Ordnername `quickbar`) und unter AddOns installieren und aktivieren.

Die Knöpfe erscheinen für Administratoren und für Benutzer mit dem Recht **`quickbar[]`** (Rollen → Allgemeine Rechte).

Quickbar und [quick_navigation](https://github.com/FriendsOfREDAXO/quick_navigation) können nebeneinander laufen. Bei
der Installation übernimmt Quickbar die Favoriten aus quick_navigation (Kategorien und AddOn-Seiten) für jeden Benutzer,
der in Quickbar noch keine Favoriten hat.

## Befehlspalette

**⌘K** (Mac) bzw. **Strg+K** – oder die Lupe in der Kopfleiste – öffnet die Palette. Ohne Eingabe zeigt sie die
Favoriten, die **zuletzt geöffneten** Treffer (im Browser gespeichert) und die **zuletzt bearbeiteten** Artikel; beim
Tippen sucht sie live, gruppiert nach Quelle, die Fundstellen hervorgehoben.

| Taste | Wirkung |
| --- | --- |
| ⌘K / Strg+K | Palette öffnen bzw. schließen |
| ↑ ↓ | Treffer wählen |
| Bild ↑ / Bild ↓ | zur vorigen / nächsten Gruppe |
| ↵ | öffnen |
| ⌘↵ / Strg+↵ / ⇧↵ | in neuem Tab öffnen |
| → / ← | Zusatzaktionen des Treffers (z. B. „In der Struktur zeigen“, „Ansehen“) |
| ⌘D / Strg+D | zu den Favoriten bzw. entfernen |
| esc | Auswahl der Quelle schließen, Eingabe leeren, dann schließen |

Nur in einer Quelle suchen: entweder über die Auswahl links neben dem Suchfeld („Alles“, „Seiten“, „Medien“ …, das
Kürzel steht daneben) oder direkt mit dem Kürzel. Eine Zahl findet den Artikel mit dieser ID.

| Kürzel | Quelle |
| --- | --- |
| `f:` | Favoriten |
| `>` | Befehle – siehe unten |
| `w:` | Unveröffentlicht – Seiten, deren Arbeitsversion vom Live-Stand abweicht (nur mit Plugin Arbeitsversion) |
| `p:` | Backend-Seiten (auch Unterseiten von AddOns) |
| `a:` | Artikel und Kategorien – nach Name oder ID |
| `m:` | Medienpool – Medien nach Titel und Dateiname (mit Vorschaubild) und Medienkategorien |
| `s:` | Snippets – Übersetzungen und Snippets (nur mit dem AddOn Snippets) |
| `y:` | YForm-Datensätze – Textfelder aller Tabellen, die man sehen darf, oder die ID (nur mit YForm) |
| `u:` | Benutzer (nur mit Recht auf die Benutzerverwaltung) |

Treffer im Medienpool öffnen sich im Medienpool-Fenster von REDAXO 5.

### Favoriten

Jeder Benutzer hat eigene Favoriten – auf dem Server gespeichert, also in jedem Browser gleich. Der **Stern in der
Kopfleiste** ist gefüllt, wenn die aktuelle Seite gemerkt ist; ein Klick öffnet die Favoriten mit „Diese Seite merken“
bzw. „Gemerkt – entfernen“. In der Palette wird mit dem Stern an einem Treffer oder mit **⌘D / Strg+D** gemerkt, der
Befehl **„Diese Seite merken“** (`>`) merkt die aktuelle Seite. Gespeichert wird die Adresse ohne Sicherheitstoken;
Befehle mit Token wie „Cache löschen“ lassen sich nicht merken.

### Snippets

Mit dem AddOn [Snippets](https://github.com/FriendsOfREDAXO/snippets) sucht die Palette (Kürzel `s:`) in

- **Übersetzungen** (`rex_snippets_string` und `rex_snippets_string_value`): nach Schlüssel und Text in allen
  Sprachen. Der Titel ist der Text in der Backendsprache des Benutzers (sonst in der Startsprache), die zweite Zeile
  der Schlüssel. Der Treffer öffnet die Übersetzungen, gefiltert auf den Schlüssel
  (`snippets/translations&search=<schlüssel>`).
- **Snippets** (`rex_snippets_snippet`): nach Schlüssel, Titel, Beschreibung und Inhalt. Mit Bearbeitungsrecht öffnet der
  Treffer das Formular des Snippets, sonst die Übersicht, gefiltert auf den Schlüssel.

Rechte wie im AddOn Snippets: Übersetzungen nur mit `snippets[translate]` oder `snippets[admin]`, Snippets mit
`snippets[viewer]`, `snippets[editor]` oder `snippets[admin]`; bearbeiten nur Editoren, PHP-Snippets nur mit
`snippets[admin]`. Zusätzlich muss die jeweilige Backend-Seite für den Benutzer erreichbar sein.

### Unveröffentlicht

Mit dem Plugin Arbeitsversion (structure/version) listet die Palette Seiten, deren Arbeitsversion vom Live-Stand
abweicht – Blöcke, Reihenfolge oder Inhalte, „neu“ für Seiten ohne Live-Stand. Ohne Eingabe stehen die neuesten gleich
mit in der Palette, `w:` zeigt alle.

### Befehle

Mit `>` zeigt die Palette Befehle, passende erscheinen auch in der normalen Suche – jeweils nur, wenn der Benutzer sie
ausführen darf:

- Neuer Artikel / neue Kategorie – in der Kategorie, in der man gerade ist (sonst Hauptebene)
- Medium hochladen (im Medienpool-Fenster)
- Neuer Datensatz für jede YForm-Tabelle mit Bearbeitungsrecht
- nur Admins: Tabellenstruktur bearbeiten (YForm), neuer Benutzer, Cache löschen

Weitere Befehle trägt ein AddOn über den Extension Point `QUICKBAR_COMMANDS` ein (Liste von `Item`, die Suche im Parameter
`query`, Rechte über `$query->user`):

```php
use Klxm\Quickbar\Item;

rex_extension::register('QUICKBAR_COMMANDS', static function (rex_extension_point $ep): array {
    $commands = $ep->getSubject();
    if ($ep->getParam('query')->user->isAdmin()) {
        $commands[] = new Item('Sitemap neu erzeugen', rex_url::backendPage('seo/sitemap', ['func' => 'generate'], false), icon: 'rex-icon fa-sitemap');
    }

    return $commands;
});
```

## Strukturbaum

Der Knopf neben dem Stern öffnet die Struktur als Baum – aufgeklappt bis zum Artikel bzw. zur Kategorie, auf der man
gerade ist. Unterebenen werden erst beim Aufklappen geladen. Bei mehreren Sprachen wird oben umgeschaltet. Wer nur Teile
der Struktur darf, sieht seine Mountpoints. Das Suchfeld oben im Baum durchsucht die ganze Struktur (Name oder ID).

Tastatur: ↓ springt vom Suchfeld in den Baum; im Baum ↑ ↓, → aufklappen, ← zuklappen, Pos1/Ende, ↵ öffnen (⌘↵ neuer
Tab), ein Buchstabe springt zum nächsten Eintrag mit diesem Anfang, esc schließt.

## YForm

Mit YForm erscheint ein weiterer Knopf in der Kopfleiste: Er listet die Tabellen, die der Benutzer sehen darf, „+“ legt
direkt einen neuen Datensatz an (nur mit Bearbeitungsrecht), und „In Datensätzen suchen“ öffnet die Palette mit `y:`.

## Medienpool

Der Medienpool ist in REDAXO 5 ein eigenes Fenster. Dort erweitert Quickbar das vorhandene Suchfeld:

- **Live-Suche** mit Vorschaubild, Dateiname, Kategorie und Größe; ↑ ↓ wählen, ↵ öffnet das Medium
- **Zuletzt bearbeitet** bei einem Klick ins leere Suchfeld
- **Übernehmen** im Auswahl-Modus eines Medienfelds bzw. einer Medienliste, mit den erlaubten Dateitypen des Felds
- **Sortierung** der Liste: neueste zuerst, Dateiname oder Titel (bleibt gespeichert)
- **Blättern** in der Detailansicht mit ‹ › bzw. ← →, in der Reihenfolge der Liste

Hat der Benutzer quick_navigation (Recht `quick_navigation[]`), bleibt dieser Teil aus – quick_navigation bringt dort
eigene Suche, Sortierung und Blättern mit.

## Linkmap

Die klassische Linkmap bekommt oben ein Suchfeld: Artikel und Kategorien nach Name oder ID, mit Pfad, in der Sprache der
Linkmap und nach den Rechten des Benutzers. Im Auswahl-Modus übernimmt ↵ bzw. „übernehmen“ den Artikel direkt.
AddOns, die die Linkmap durch eine eigene Seite ersetzen, bekommen kein Suchfeld.

## Rechte

Die Suche läuft über API-Funktionen (nur lesend, Favoriten mit CSRF-Token). Quickbar lädt nur für angemeldete Benutzer
mit `quickbar[]` oder Admin-Rechten, nicht auf der Seite der Zwei-Faktor-Prüfung. Jede Quelle prüft selbst:

- **Seiten:** `rex_be_page::checkPermission()` – wie die Navigation; versteckte Seiten und Popups bleiben draußen
  (außer dem Medienpool)
- **Struktur, Baum, Unveröffentlicht:** Kategorie-Rechte (`rex_structure_perm`, Mountpoints) und Sprach-Rechte
- **Medien:** Medienpool-Rechte je Kategorie (`rex_media_perm`)
- **Snippets:** siehe oben
- **YForm:** Lese- bzw. Bearbeitungsrecht je Tabelle; „+“ nur mit Bearbeitungsrecht
- **Benutzer:** Recht `users[]`; Administratoren erscheinen nur für Administratoren
- **Befehle:** je Befehl das passende Recht; YForm-Designer, neuer Benutzer und Cache löschen nur für Admins

## Eigene Quellen

Eine Quelle implementiert `Klxm\Quickbar\Provider` und wird im `boot.php` des eigenen AddOns angemeldet:

```php
use Klxm\Quickbar\Action;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;

final class NewsProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('project_quickbar_news');
    }

    public function search(Query $query): iterable
    {
        // Rechte zuerst – nur liefern, was der Benutzer öffnen darf
        if ($query->isEmpty() || !$query->user->hasPerm('news[]')) {
            return;
        }

        $rows = rex_sql::factory()->getArray(
            'SELECT id, title, teaser, online, article_id FROM ' . rex::getTable('news') . ' WHERE title LIKE ? LIMIT 50',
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
                actions: [new Action(rex_i18n::msg('project_quickbar_view'), rex_getUrl((int) $row['article_id']), 'rex-icon fa-external-link', external: true)],
                score: $score,
            );
        }
    }
}
```

```php
// boot.php des eigenen AddOns
if (rex::isBackend() && rex_addon::get('quickbar')->isAvailable()) {
    Klxm\Quickbar\Quickbar::register('news', NewsProvider::class, priority: 40, prefix: 'n');
}
```

- `Quickbar::register(key, provider, priority, prefix, limit)` – `provider` als Objekt oder Klassenname (wird erst bei der
  Suche erzeugt). `priority` ordnet die Gruppen (Favoriten 110, Seiten 100, Befehle 95, Unveröffentlicht 92,
  Struktur 90, Medien 80, Snippets 70, YForm 60, Benutzer 50), ein gleicher `key` ersetzt eine vorhandene Quelle,
  `prefix` ist das Kürzel, `limit` die Zahl der Treffer ohne Kürzel (Standard 6).
- `Quickbar::unregister('users')` schaltet eine eingebaute Quelle ab – auch eine, die erst später angemeldet wird.
- Wer erst kurz vor der Suche anmelden möchte (z. B. abhängig von der Konfiguration), nutzt den Extension Point
  `QUICKBAR_PROVIDERS`; er wird einmal vor der ersten Suche ausgelöst (Subject: die angemeldeten Schlüssel).
- `Query` – `term`, `words`, `user` (`rex_user`), `limit`, `scoped`, `isEmpty()`, `isId()`, `like()` (fertiges Muster für
  SQL `LIKE`) und `score()` für die Reihenfolge (0 = passt nicht).
- `Item` – Titel, Adresse, zweite Zeile, Icon oder Vorschaubild, Badge, Zusatzaktionen, `popup` (Adresse im
  Medienpool-Fenster öffnen); `score` sortiert innerhalb der Gruppe.

Wirft eine Quelle eine Exception, fehlt nur ihre Gruppe (im Debug-Modus wird der Fehler angezeigt, sonst geloggt).

## Domains

Mit yrewrite kennt Quickbar die Domains von selbst. Ab zwei Domains zeigt der Strukturbaum oben eine Auswahl (vorgewählt
ist die Domain der aktuellen Seite); der Baum beginnt dann in der Einstiegskategorie der Domain. In der Palette tragen
Artikel und Kategorien die Domain als Badge.

Weitere Domains trägt ein AddOn über den Extension Point `QUICKBAR_DOMAINS` ein:

```php
use Klxm\Quickbar\Domain\Domain;

rex_extension::register('QUICKBAR_DOMAINS', static function (rex_extension_point $ep): array {
    $domains = $ep->getSubject();
    $domains[] = new Domain('example', 'example.com', 12, 'https://example.com/');

    return $domains;
});
```

## Unterschiede zur Version für REDAXO 6

- Installation als AddOn über den Installer bzw. als Ordner, `package.yml` statt Composer-Paket; Recht `quickbar[]`.
- Quellen werden mit `Quickbar::register()` angemeldet – es gibt kein Attribut `#[AsQuickbarProvider]` und keine
  automatische Suche nach Klassen.
- Extension Points als Namen: `QUICKBAR_COMMANDS`, `QUICKBAR_DOMAINS`, `QUICKBAR_PROVIDERS` statt Klassen.
- yrewrite-Domains sind eingebaut.
- **Nicht enthalten:** „Meine Einstellungen“ (Farben, Schriftgröße, Schaltflächen nach Bedeutung, Hell/Dunkel aus der
  Kopfleiste) – REDAXO 5 hat dafür kein Token-System; Hell/Dunkel stellt man wie gewohnt im Profil ein.
- **Neu:** Quelle Snippets (Übersetzungen und Snippets).
- Medienpool und „Medium hochladen“ öffnen sich im Medienpool-Fenster; Auswahl auch für Medienlisten.
- Die Medienpool-Erweiterung bleibt aus, solange quick_navigation für den Benutzer aktiv ist.
- Tests: nur Unit-Tests (ohne REDAXO); die Integrationstests der Version für REDAXO 6 fehlen.

## Technik

- Knöpfe in der Meta-Navigation der Kopfleiste (Extension Point `META_NAVI`) – hell, dunkel und in der schmalen Ansicht
- `<dialog>` mit ARIA-Combobox und Listbox, Baum als ARIA-Tree, Ansagen für Screenreader, `prefers-reduced-motion`
- Farben über eigene Tokens, die den hellen und dunklen Modus von REDAXO 5 aufgreifen
- keine Inline-Skripte, -Styles und -Handler (Content-Security-Policy)

## Tests

Die Unit-Tests (Relevanz der Suche, Favoriten-Adressen) laufen ohne REDAXO:

```bash
composer install
vendor/bin/phpunit
```

## Autor

**Thomas Skerbis** ([skerbis](https://github.com/skerbis)) für [KLXM Crossmedia](https://klxm.de)

## Lizenz

MIT, siehe [LICENSE](LICENSE).
