# Changelog

## 1.0.0-beta.18 – 2027-01-01

- Neuer Button **Medienpool** in der Leiste oben: öffnet den Medienpool im Overlay des Cores, die aktuelle Seite mit ungespeicherten Eingaben bleibt stehen. Mit Strg/⌘ oder mittlerer Maustaste in einem neuen Tab. Nur mit Recht auf den Medienpool.
- Die Buttons der Leiste sind dezenter und heben sich weniger vom Hintergrund ab; kräftiger erst beim Drüberfahren oder bei offenem Panel.

## 1.0.0-beta.17 – 2026-12-23

- An den REDAXO-Core angepasst (#6906, typisierte Extension Points für Start, Ausgabe und Sitzung): Darstellung und Leiste im Backend hängen an `ResponseOutputFilter`. **Verlangt** REDAXO-Core 6.x ab #6906.

## 1.0.0-beta.16 – 2026-12-23

- An den REDAXO-Core angepasst (#6892, typisierte Extension Points des Backend-Layouts): die Suche in der Linkmap hängt an `BackendPageAfterTitle`. **Verlangt** REDAXO-Core 6.x ab #6892.
- Strg/⌘ + K öffnet die Befehlspalette nicht mehr, wenn ein Editor das Kürzel schon nutzt (z. B. Link in tiptap).

## 1.0.0-beta.15 – 2026-12-22

- **Medienpool an den neuen Core angepasst** (REDAXO-Core #6891, #6898): Die Live-Suche hängt sich jetzt direkt an das Suchfeld des Cores und funktioniert damit auch im Overlay und beim Auswählen eines Mediums (der Core ruft dort `MediaListToolbar` nicht mehr auf). Auswahl-Modus, Dateitypen und Sprache liest sie aus dem Suchformular.
- Medien suchen (Live-Suche im Medienpool und `m:` in der Palette) jetzt mit der Suche des Cores: Dateiname, Originalname, Titel und alle Text-Metafelder (z. B. Alt-Text); mehrere Wörter müssen alle passen, `type:jpg,png` filtert nach Endung – dieselben Treffer wie die Liste des Medienpools.
- Die Trefferliste steht linksbündig unter dem Suchfeld.
- Entfernt: der Sortier-Knopf neben der Suche – der Core hat jetzt eine eigene Sortierung (die Umsortierung von quickbar hätte sie überstimmt) – und das Blättern in der Detailansicht, die der Core jetzt als Overlay ohne Einhängepunkt zeigt.
- **Verlangt** den REDAXO-Core ab Stand 22.12.2026.

## 1.0.0-beta.14 – 2026-12-12

- Gruppe „Arbeitsversion“: Die Seiten mit unveröffentlichten Änderungen kommen jetzt vom Core (`ArticleRevision::findChanged()`, REDAXO-Core #6852) statt aus einem eigenen Vergleich aller Seiten. Schneller bei vielen Seiten, und quickbar zeigt dieselben Seiten wie das Backend. Verlangt REDAXO-Core 6.x ab #6852.
- Themes: Die Nummern der Blöcke im Bearbeiten-Kopf und die Köpfe von Offline-Blöcken (REDAXO-Core #6866) übernehmen die Farben des Themes – hell und dunkel, auch bei „Eigene Farbe“ und „Hoher Kontrast“.

## 1.0.0-beta.13 – 2026-12-11

- Schaltflächen nach Bedeutung: Seit REDAXO-Core #6853 ist Speichern die Hauptaktion eines Formulars (statt der Variante „success“). Speichern bleibt grün, andere Hauptaktionen in der Farbe des Themes.

## 1.0.0-beta.12 – 2026-12-09

- Darstellung: Die Farben sind jetzt eingeklappt. Ein Knopf mit Farbfächer zeigt die aktuelle Farbe und öffnet erst auf Klick die Auswahl (samt Reglern von „Eigene Farbe“) – das Fenster bleibt kurz.

## 1.0.0-beta.11 – 2026-12-09

- Farbe **Grün** entfernt – es bleiben REDAXO, fluid, Sand, Blau, Petrol, Malve, Weiß, Hoher Kontrast und Eigene Farbe. Wer Grün eingestellt hatte, sieht wieder die Farben des Cores; ein grünes Backend geht weiter über **Eigene Farbe**.

## 1.0.0-beta.10 – 2026-12-09

- Neue Farbe **Eigene Farbe**: Farbton (0–359°) und Stärke (0–100 %) per Schieberegler, wirkt sofort und wird je Benutzer gespeichert. Alle Farben des Backends werden daraus in OKLCH berechnet, hell und dunkel, mit fester Helligkeit je Farbe – bei jedem Farbton und jeder Stärke erreichen Texte mindestens 6,5:1, Links und Schrift auf dem Akzent mindestens 4,5:1, Eingaberahmen 3:1 (geprüft über den ganzen Farbkreis). Die Werte kommen per Nonce des Cores in den Seitenkopf, also ohne Flackern und CSP-konform.

## 1.0.0-beta.9 – 2026-12-08

- Themes: Der Kopf von Bearbeiten- und Hinzufügen-Abschnitten ist eine helle Tönung der Theme-Farbe mit normaler Schrift. Seit REDAXO-Core #6848 ist die Schrift dort dunkel; die Themes färbten den Kopf noch kräftig ein, dadurch war etwa der Domainname bei yrewrite extras (Theme „Sand“) dunkel auf dunkel. Alle Themes erreichen dort jetzt mindestens 7:1, hell wie dunkel.
- Knöpfe im Kopf von Bearbeiten-Abschnitten folgen jetzt auch dem Theme (der Core kehrt sie dort nicht mehr um).

## 1.0.0-beta.8 – 2026-12-03

- Hoher Kontrast: Kopfzeilen von Listen und Bereichen wieder lesbar (helle Fläche mit kräftiger Linie, dunkel umgekehrt), Reiter mittelgrau statt schwarz.

## 1.0.0-beta.7 – 2026-12-03

- Sand: Schaltflächen mit Rahmen statt Füllung – Rahmen und Schrift in der Farbe der Aktion (Hauptaktion nachtblau bzw. sandbeige, Speichern grün, Löschen rot), im Dunkelmodus auf einer leichten Tönung. Kontrast in jedem Zustand mindestens 4,5:1.

## 1.0.0-beta.6 – 2026-12-03

- Sand: Hauptbereich heller als die Seitenleiste; im Dunkelmodus warmes Sandbeige statt Pflaume als Akzent.

## 1.0.0-beta.5 – 2026-12-03

- Neue Farbe **Sand** im Stil von KLXM: helles Beige mit Abstufungen bis Weiß, auch die Seitenleiste, Nachtblau für Schaltflächen, Pflaume für Links, Hauptbereich heller als die Seitenleiste; dunkel mit warmem Sandbeige als Akzent (Kontrast geprüft). Neun Farben in drei Reihen.

## 1.0.0-beta.4 – 2026-12-03

- **Meine Einstellungen** statt nur Darstellung: Hell/Dunkel/Automatisch, Backendsprache und Startseite nach dem Anmelden direkt aus der Kopfleiste (geschrieben in den Benutzer des Cores, wie im Profil).
- **Schaltflächen nach Bedeutung** (Standard an): Speichern, Übernehmen und Editieren grün, Löschen rot, Hauptaktion in der Theme-Farbe.
- Zwei neue Farben: **fluid** (Orange und Nachtblau) und **Hoher Kontrast** (7:1, dickerer Fokus, unterstrichene Links).
- Kleinere Farbfelder, acht Farben in zwei Reihen.

## 1.0.0-beta.3 – 2026-12-03

- **Darstellung je Benutzer:** neuer Paletten-Knopf in der Kopfleiste mit sechs Farben fürs Backend (REDAXO, Blau, Grün, Weiß, Malve, Petrol – jeweils hell und dunkel, Kontrast nach WCAG geprüft) und einem Schieberegler für die Schriftgröße (85–130 %). Wirkt sofort, gespeichert auf dem Server; Rot bleibt „löschen“ und Fehlern vorbehalten.

## 1.0.0-beta.2 – 2026-11-29

- Bricht: Attribut heißt jetzt `#[AsQuickbarProvider]` (statt `#[AsProvider]`) – eigene Quellen anpassen, danach `bin/console cache:clear`
- Kommentare im Code (PHP, JS, CSS) englisch

## 1.0.0-beta.1 – 2026-11-18

Neuentwicklung von quick_navigation für REDAXO 6 als eigenes KLXM-AddOn „Quickbar“ (klxm/quickbar). quick_navigation für REDAXO 5 bleibt bei Friends Of REDAXO.

- Befehlspalette mit ⌘K / Strg+K und Suchknopf in der Kopfleiste
- Live-Suche über Backend-Seiten, Artikel und Kategorien, Medienpool und Benutzer – nach den Rechten des Benutzers
- Kürzel `p:`, `a:`, `m:`, `u:` für die Suche in einer Quelle
- Zuletzt geöffnet (im Browser) und zuletzt bearbeitet
- Zusatzaktionen je Treffer, Öffnen in neuem Tab
- Erweiterbar über `#[AsProvider]` bzw. `Quickbar::register()`
- Strukturbaum neben der Suche: aufgeklappt bis zur aktuellen Seite, lädt Ebenen nach, Sprachumschaltung, Mountpoints
- Medienpool: Live-Suche im Suchfeld mit „zuletzt bearbeitet“, Übernehmen im Auswahl-Modus, Sortierung (neueste, Dateiname, Titel)
- Strukturbaum mit Suche (ganze Struktur, Treffer mit ihren Kategorien); Kopfleiste nur mit Symbol-Knöpfen (Lupe, Baum)
- Domains: Extension Point QuickbarDomains für AddOns (fluid, yrewrite …) – Domain-Auswahl im Strukturbaum, Domain-Badge in der Palette
- Medienpool: Blättern in der Detailansicht (‹ ›, Pfeiltasten, Vorschau), Liste mit eindeutiger Reihenfolge
- YForm: Knopf mit den erlaubten Tabellen und „+“ für neue Datensätze, Suche in Datensätzen mit y:
- Befehle mit > (neuer Artikel/Kategorie hier, Medium hochladen, neuer Datensatz; Admins: Designer, neuer Benutzer, Cache löschen), erweiterbar per QuickbarCommands
- Unveröffentlicht (w:): Seiten mit abweichender Arbeitsversion, ohne Eingabe gleich in der Palette
- Palette: Auswahl der Quelle neben dem Suchfeld (Dropdown des Cores, Kürzel klein daneben) statt Kürzel-Chips im Fuß
- Favoriten je Benutzer (Stern, ⌘D, „Aktuelle Seite merken“, f:), Medienkategorien in der Suche, Favoriten ganz oben
- Favoriten-Stern in der Kopfleiste: gefüllt bei gemerkter Seite, Panel mit „Diese Seite merken“ und den Favoriten
- README auf Englisch (README.md) und Deutsch (README.de.md)
- Linkmap: Live-Suche über Artikel und Kategorien (Name, ID), zuletzt bearbeitet, „übernehmen“ im Auswahl-Modus
- Barrierefreiheit: axe-Prüfung ohne Befunde – Listboxen nur mit Optionen, Kontraste (aktive Zeile, Offline, Panel-Köpfe), Panels als Dialog, Schließen-Knopf benannt
- Tests: PHPUnit für Query::score(), Favorites::normalize() und die Rechteprüfung aller Quellen (Integration)
