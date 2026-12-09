<p align="right">🌎 <a href="https://github.com/KLXM/quickbar/blob/main/README.md">English</a></p>

![Quickbar für REDAXO 6 – Befehlspalette, Favoriten, Strukturbaum](https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-title.png)

# Quickbar für REDAXO 6

**Der Nachfolger von [quick_navigation](https://github.com/FriendsOfREDAXO/quick_navigation) für REDAXO 6.**

Schnell überall hin im Backend: eine **Befehlspalette** mit Live-Suche über Seiten, Struktur, Medien, YForm-Datensätze
und Benutzer und mit **Befehlen** (`>`), **Favoriten** je Benutzer, ein **Strukturbaum** mit Suche, **YForm-Tabellen**
mit „+“ für neue Datensätze und eine **Live-Suche im Medienpool** – immer nur über das, was der angemeldete Benutzer auch
öffnen darf. Andere AddOns erweitern die Suche um eigene Quellen und tragen ihre Domains ein.

![Lupe, Favoriten, Strukturbaum und YForm-Tabellen in der Kopfleiste](https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-header.png)

> Quickbar ist der Nachfolger von [quick_navigation](https://github.com/FriendsOfREDAXO/quick_navigation): neu
> entwickelt für REDAXO 6, als eigenes AddOn von KLXM mit neuem Namen. **quick_navigation für REDAXO 5 wird bei Friends Of REDAXO
> weiter gepflegt**; Updates kommen dort wie gewohnt über den Installer.

## Installation

```bash
composer require klxm/quickbar:^1.0@beta
php bin/console migrate
```

## Befehlspalette

**⌘K** (Mac) bzw. **Strg+K** – oder die Lupe in der Kopfleiste – öffnet die Palette. Ohne Eingabe zeigt sie die Favoriten, die
**zuletzt geöffneten** Treffer (im Browser gespeichert) und die **zuletzt bearbeiteten** Artikel; beim Tippen sucht sie
live, gruppiert nach Quelle, die Fundstellen hervorgehoben.

<p>
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-palette-empty.png" width="49%" alt="Palette ohne Eingabe: zuletzt bearbeitet">
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-palette.png" width="49%" alt="Palette mit Treffern aus Seiten und Struktur">
</p>

| Taste | Wirkung |
| --- | --- |
| ⌘K / Strg+K | Palette öffnen bzw. schließen |
| ↑ ↓ | Treffer wählen |
| Bild ↑ / Bild ↓ | zur vorigen / nächsten Gruppe |
| ↵ | öffnen |
| ⌘↵ / Strg+↵ / ⇧↵ | in neuem Tab öffnen |
| → / ← | Zusatzaktionen des Treffers (z. B. „In der Struktur zeigen“, „Ansehen“) |
| ⌘D / Strg+D | zu den Favoriten bzw. entfernen |
| esc | Eingabe leeren, dann schließen |

Nur in einer Quelle suchen: entweder über die Auswahl links neben dem Suchfeld („Alles“, „Seiten“, „Medien“ …, das
Kürzel steht klein daneben) oder direkt mit dem Kürzel. Die Auswahl setzt das Kürzel ins Feld und behält den Suchbegriff;
wer das Kürzel tippt, sieht die Auswahl mitgehen. Eine Zahl findet den Artikel mit dieser ID.

![Auswahl der Quelle mit Kürzeln](https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-scope.png)

| Kürzel | Quelle |
| --- | --- |
| `f:` | Favoriten |
| `>` | Befehle – siehe unten |
| `w:` | Unveröffentlicht – Seiten, deren Arbeitsversion vom Live-Stand abweicht (nur mit aktiver Arbeitsversion) |
| `p:` | Backend-Seiten (auch Unterseiten von AddOns) |
| `a:` | Artikel und Kategorien – nach Name oder ID |
| `m:` | Medienpool – Medien nach Titel und Dateiname (mit Vorschaubild) und Medienkategorien |
| `y:` | YForm-Datensätze – Textfelder aller Tabellen, die man sehen darf, oder die ID (nur mit YForm) |
| `u:` | Benutzer (nur mit Recht auf die Benutzerverwaltung) |

<p>
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-palette-media.png" width="49%" alt="Nur im Medienpool suchen mit m:">
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-dark.png" width="49%" alt="Palette im dunklen Design">
</p>

### Favoriten

Jeder Benutzer hat eigene Favoriten – auf dem Server gespeichert, also in jedem Browser gleich.

Der **Stern in der Kopfleiste** ist gefüllt, wenn die aktuelle Seite gemerkt ist. Ein Klick öffnet die Favoriten: oben
„Diese Seite merken“ bzw. „Gemerkt – entfernen“, darunter die Favoriten zum Springen (× entfernt, ab acht mit Filter),
unten „In der Palette durchsuchen“.

<p>
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-favorites.png" width="40%" alt="Favoriten-Panel am Stern in der Kopfleiste">
</p>

In der Palette wird mit dem Stern an einem Treffer oder mit **⌘D / Strg+D** gemerkt: Seiten, Artikel, Kategorien, Medien, Medienkategorien, YForm-Datensätze
und Befehle wie „Neuer Datensatz: Projekte“. Der Befehl **„Diese Seite merken“** (`>`) merkt die Seite, auf der man
gerade ist – auch eine gefilterte YForm-Liste oder die Seite eines AddOns. Ohne Eingabe stehen die Favoriten ganz oben,
`f:` zeigt nur sie; derselbe Stern entfernt sie wieder.

Gespeichert wird die Adresse ohne Sicherheitstoken. Seiten zum Ansehen, Bearbeiten und Anlegen brauchen keins
(YForm prüft das Token erst beim Speichern und Löschen per POST), Befehle mit Token wie „Cache löschen“ lassen sich nicht
merken.

### Unveröffentlicht

Ist die Arbeitsversion aktiv (System → Einstellungen), listet die Palette Seiten, deren Arbeitsversion vom Live-Stand
abweicht – Blöcke, Reihenfolge, Inhalte oder Status, „neu“ für Seiten ohne Live-Stand. Ohne Eingabe stehen die neuesten
gleich mit in der Palette, `w:` zeigt alle; Pfad, Zeitpunkt und wer zuletzt geändert hat stehen in der zweiten Zeile.
Das gilt für die Arbeitsversion des Cores und damit auch für fluid.

![Unveröffentlichte Arbeitsversionen](https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-workversion.png)

### Befehle

Mit `>` zeigt die Palette Befehle, passende erscheinen auch in der normalen Suche – jeweils nur, wenn der Benutzer sie
ausführen darf:

- Neuer Artikel / neue Kategorie – in der Kategorie, in der man gerade ist (sonst Hauptebene)
- Medium hochladen
- Neuer Datensatz für jede YForm-Tabelle mit Bearbeitungsrecht
- nur Admins: Tabellenstruktur bearbeiten (YForm-Designer), neuer Benutzer, Cache löschen

Befehle landen nicht unter „Zuletzt geöffnet“.

![Befehle in der Palette](https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-commands.png)

Weitere Befehle trägt ein AddOn über den Extension Point `QuickbarCommands` ein (Liste von `Item`, Rechte über
`$ep->query->user`):

```php
Extension::register(QuickbarCommands::class, static function (QuickbarCommands $ep): array {
    $commands = $ep->subject;
    if ($ep->query->user->admin) {
        $commands[] = new Item('Sitemap neu erzeugen', Url::backendPage('seo/sitemap', ['func' => 'generate']), icon: 'rex-icon fa-sitemap');
    }

    return $commands;
});
```

## Meine Einstellungen

Der Knopf mit dem Benutzer-Zahnrad in der Kopfleiste öffnet die Einstellungen des eigenen Benutzers – ohne Umweg über
das Profil:

- **Hell, Dunkel oder Automatisch** – die Einstellung des Profils, wirkt sofort (ausgegraut, wenn das System ein Schema
  vorgibt)
- **Farben**: REDAXO, fluid, Sand, Blau, Grün, Petrol, Malve, Weiß und **Hoher Kontrast** (Texte und Schaltflächen 7:1,
  dickerer Fokus, unterstrichene Links), jeweils hell und dunkel
- **Eigene Farbe**: Farbton (0–359°) und Stärke (0–100 %) per Regler – daraus berechnet Quickbar alle Farben in OKLCH,
  hell und dunkel; die Helligkeit jeder Farbe ist fest, so bleibt der Kontrast bei jedem Farbton gleich
- **Schriftgröße** von 85 bis 130 %
- **Schaltflächen nach Bedeutung** (Standard an): Speichern, Übernehmen und Editieren grün, Löschen rot, die Hauptaktion
  in der Farbe oben – statt alles in der Akzentfarbe des Cores
- **Backendsprache** und **Startseite nach dem Anmelden** – wie im Profil

Farben, Schrift und Schaltflächen speichert Quickbar je Benutzer; Schema, Sprache und Startseite schreibt es in den
Benutzer des Cores. Die Farben ersetzen nur Farb-Tokens des Cores, alle Texte erreichen mindestens 4,5:1. Gesetzt wird
die Wahl serverseitig am `<html>` (`data-qb-theme`, `data-qb-scale`, `data-qb-buttons`) – ohne Flackern, ohne
Inline-Styles. Farbton und Stärke der eigenen Farbe stehen als `--qb-hue` und `--qb-tint` in einem `<style>` im Kopf, mit
der Nonce des Cores (CSP).

<p>
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-settings-fluid.png" width="49%" alt="Meine Einstellungen mit der Farbe fluid">
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-settings-contrast-dark.png" width="49%" alt="Hoher Kontrast im dunklen Schema">
</p>

## Strukturbaum

Der Knopf neben dem Stern öffnet die Struktur als Baum – aufgeklappt bis zum Artikel bzw. zur Kategorie, auf der man
gerade ist. Unterebenen werden erst beim Aufklappen geladen. Ein Klick auf eine Kategorie öffnet sie in der Struktur,
auf einen Artikel dessen Inhalt; „Inhalt bearbeiten“ und „Ansehen“ erscheinen beim Überfahren. Bei mehreren Sprachen
wird oben umgeschaltet. Wer nur Teile der Struktur darf, sieht seine Mountpoints.

Das Suchfeld oben im Baum durchsucht die ganze Struktur (Name oder ID) und zeigt nur die Treffer mit ihren Kategorien,
aufgeklappt.

<p>
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-tree.png" width="40%" alt="Strukturbaum, aufgeklappt bis zur aktuellen Seite">
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-tree-search.png" width="40%" alt="Suche im Strukturbaum">
</p>

Tastatur: Das Suchfeld hat beim Öffnen den Fokus, ↓ springt in den Baum, ↵ öffnet den ersten Treffer. Im Baum: ↑ ↓,
→ aufklappen bzw. hinein, ← zuklappen bzw. hinauf, Pos1/Ende, ↵ öffnen (⌘↵ neuer Tab), ein Buchstabe springt zum
nächsten Eintrag mit diesem Anfang, esc schließt.

## YForm

Mit YForm erscheint ein weiterer Knopf in der Kopfleiste: Er listet die Tabellen, die der Benutzer sehen darf (ab sieben
mit Filter), „+“ legt direkt einen neuen Datensatz an (nur mit Bearbeitungsrecht), und „In Datensätzen suchen“ öffnet die
Palette mit `y:`. Die Suche geht über alle Textfelder der erlaubten Tabellen; ohne Suchbegriff zeigt `y:` die neuesten
Datensätze je Tabelle.

<p>
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-yform.png" width="34%" alt="YForm-Tabellen mit + für neue Datensätze">
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-yform-search.png" width="64%" alt="Suche in YForm-Datensätzen mit y:">
</p>

## Medienpool

Der Medienpool läuft in REDAXO 6 als eigenes Fenster bzw. als Overlay beim Auswählen eines Mediums. Dort erweitert
Quickbar das vorhandene Suchfeld:

- **Live-Suche:** Treffer erscheinen beim Tippen unter dem Feld (Vorschaubild, Dateiname, Kategorie, Größe), ↑ ↓ wählen,
  ↵ öffnet das Medium.
- **Zuletzt bearbeitet:** ein Klick ins leere Suchfeld zeigt die zuletzt geänderten Medien.
- **Auswählen:** im Auswahl-Modus eines Medienfelds hat jeder Treffer „übernehmen“, ↵ übernimmt direkt; die erlaubten
  Dateitypen des Felds gelten auch hier.
- **Sortierung:** der Knopf neben der Suche schaltet die Liste zwischen „neueste zuerst“, Dateiname und Titel um
  (bleibt gespeichert).
- **Blättern:** in der Detailansicht eines Mediums führen ‹ › (oder die Pfeiltasten ← →) zum vorigen bzw. nächsten
  Medium – in derselben Reihenfolge wie die Liste (Kategorie, Dateitypen, Sortierung); beim Überfahren zeigt eine
  Vorschau, wohin es geht. Auch im Auswahl-Modus, „übernehmen“ bleibt.

![Live-Suche im Medienpool beim Auswählen eines Bildes](https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-mediapool.png)

## Linkmap

Auch die Linkmap (Artikel auswählen) bekommt oben ein Suchfeld: Artikel und Kategorien nach Name oder ID, mit Pfad, in
der Sprache der Linkmap und nach den Rechten des Benutzers. Ein Klick ins leere Feld zeigt die zuletzt bearbeiteten
Artikel. Im Auswahl-Modus hat jeder Treffer „übernehmen“, ↵ übernimmt direkt; ein Klick auf die Zeile springt in der
Linkmap zur Kategorie des Artikels.

## Rechte

Die Suche läuft über API-Funktionen (nur lesend, mit CSRF-Token). Jede Quelle prüft selbst:

- **Seiten:** `Page::checkPermission()` – wie die Navigation; versteckte Seiten und Popups bleiben draußen
- **Struktur und Baum:** Kategorie-Rechte (`StructurePermission`, Mountpoints) und Sprach-Rechte
- **Medien:** Medienpool-Rechte je Kategorie (`MediaPoolPermission`)
- **YForm:** Lese- bzw. Bearbeitungsrecht je Tabelle (`Access::canView()`/`canEdit()`); „+“ nur mit Bearbeitungsrecht
- **Benutzer:** Recht `users[]`; Administratoren sehen nur Administratoren
- **Unveröffentlicht:** Kategorie- und Sprach-Rechte wie in der Struktur
- **Befehle:** je Befehl das passende Recht (Anlegen in der Kategorie, Medienpool, YForm-Bearbeitung); Designer, neuer
  Benutzer und Cache löschen nur für Admins

## Eigene Quellen

Ein AddOn liefert Treffer mit einer Klasse, die `Provider` implementiert und das Attribut `AsQuickbarProvider` trägt – mehr
braucht es nicht, die Klasse wird automatisch gefunden:

```php
use Klxm\Quickbar\Action;
use Klxm\Quickbar\AsQuickbarProvider;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use Redaxo\Core\Filesystem\Url;

#[AsQuickbarProvider('news', priority: 40, prefix: 'n')]
final class NewsProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return 'News';
    }

    public function search(Query $query): iterable
    {
        // Rechte prüfen – nur liefern, was der Benutzer öffnen darf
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
                actions: [new Action('Ansehen', $news->getUrl(), 'rex-icon rex-icon-external-link', external: true)],
                score: $score,
            );
        }
    }
}
```

- `AsQuickbarProvider(key, priority, prefix, limit)` – `priority` ordnet die Gruppen (Favoriten 110, Seiten 100, Befehle 95, Unveröffentlicht 92, Struktur 90, Medien 80,
  YForm 60, Benutzer 50),
  ein gleicher `key` mit höherer Priorität ersetzt eine vorhandene Quelle, `prefix` ist das Kürzel für `x:`, `limit` die
  Zahl der Treffer ohne Kürzel (Standard 6).
- `Query` – `term`, `words`, `user`, `limit`, `scoped` (per Kürzel gewählt), `isEmpty()`, `isId()`, `like()` (fertiges
  Muster für SQL `LIKE`) und `score()` für die Reihenfolge (gleich > beginnt mit > Wortanfang > enthalten, 0 = passt
  nicht).
- `Item` – Titel, Adresse, zweite Zeile, Icon oder Vorschaubild, Badge, Zusatzaktionen; `score` sortiert innerhalb der
  Gruppe.
- Bei leerer Eingabe darf eine Quelle Vorschläge liefern (z. B. „zuletzt bearbeitet“) oder nichts.

Ohne Attribut, etwa abhängig von der Konfiguration, im `boot()` des eigenen AddOns:

```php
Quickbar::register('news', new NewsProvider(), priority: 40, prefix: 'n');
Quickbar::unregister('users'); // eingebaute Quelle abschalten
```

Wirft eine Quelle eine Exception, fehlt nur ihre Gruppe (im Entwicklungsmodus wird der Fehler angezeigt).

## Domains

Quickbar kennt selbst keine Domains – AddOns, die welche verwalten (fluid, yrewrite …), tragen sie über den
Extension Point `QuickbarDomains` ein. Ab zwei Domains zeigt der Strukturbaum oben eine Auswahl (vorgewählt ist
die Domain der aktuellen Seite, dazu „Alle Domains“): Der Baum beginnt dann in der Einstiegskategorie der Domain, die
Einstiegskategorien der anderen Domains sind ausgeblendet, und die Suche im Baum bleibt in der Domain. In der Palette
tragen Artikel und Kategorien die Domain als Badge.

<p>
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-tree-domains.png" width="40%" alt="Domain-Auswahl im Strukturbaum">
  <img src="https://raw.githubusercontent.com/KLXM/quickbar/assets/r6-palette-domains.png" width="58%" alt="Domain als Badge in der Palette">
</p>

Eine Domain hat einen Schlüssel, einen Namen, ihre Einstiegskategorie (`0` = ganze Struktur) und die Adresse. Die
Anmeldung schadet nicht, wenn Quickbar fehlt – `::class` lädt keine Klasse, die Closure läuft nur, wenn der
Extension Point ausgelöst wird. Für yrewrite zum Beispiel:

```php
use Klxm\Quickbar\Domain\Domain;
use Klxm\Quickbar\ExtensionPoint\QuickbarDomains;
use Redaxo\Core\ExtensionPoint\Extension;
use Yakamara\YRewrite\YRewrite;

Extension::register(QuickbarDomains::class, static function (QuickbarDomains $ep): array {
    $domains = $ep->subject;
    foreach (YRewrite::getDomains() as $name => $domain) {
        if ('default' !== $name) {
            $domains[] = new Domain($name, $domain->getHost(), $domain->getMountId(), $domain->getUrl());
        }
    }

    return $domains;
});
```

Für fluid entsprechend: die Hauptdomain mit `0`, Landing-Domains mit Unterseiten mit ihrer Kategorie.

## Technik

- Lupe, Favoriten, Strukturbaum und YForm-Tabellen als Knöpfe in der Kopfleiste des Backends – ohne Eingriff in den Core
- `<dialog>` mit ARIA-Combobox und Listbox, Baum als ARIA-Tree, Ansagen für Screenreader, `prefers-reduced-motion`
- Farben und Komponenten des Cores (Tokens, Select, Dropdown) – hell und dunkel ohne eigene Regeln
- keine Inline-Styles und -Handler (Content-Security-Policy des Backends)
- mit axe geprüft (WCAG 2.2 AA und Best Practices, hell und dunkel) – ohne Befunde in Palette, Baum, Favoriten, YForm,
  Medienpool und Linkmap

## Tests

Unit-Tests (Relevanz der Suche, Favoriten-Adressen) laufen ohne REDAXO, die Integrationstests (Rechte aller Quellen,
Favoriten je Benutzer) brauchen eine REDAXO-Installation mit Datenbank. Sie legen eigene Testdaten an (alles mit
„qn-test“ im Namen) und räumen danach auf:

```bash
REDAXO_BOOTSTRAP=/pfad/zu/redaxo/.tools/bootstrap.php vendor/bin/phpunit -c /pfad/zu/quickbar/phpunit.dist.xml
```

Ohne `REDAXO_BOOTSTRAP` werden die Integrationstests übersprungen.

## Autor

**Thomas Skerbis** ([skerbis](https://github.com/skerbis)) für [KLXM Crossmedia](https://klxm.de)

## Lizenz

MIT, siehe [LICENSE](LICENSE).
