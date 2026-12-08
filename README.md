<p align="right">🌎 <a href="https://github.com/KLXM/quickbar/blob/5.x/README.de.md">Deutsch</a></p>

# Quickbar for REDAXO 5

**Command palette (⌘K / Ctrl+K) for the REDAXO 5 backend** – the port of Quickbar for REDAXO 6 (branch
[`main`](https://github.com/KLXM/quickbar/tree/main)) to REDAXO 5.18 and newer.

Get anywhere in the backend fast: a **command palette** with live search across pages, structure, media, snippets,
YForm records and users, with **commands** (`>`), **favorites** per user, a **structure tree** with search,
**YForm tables** with “+” for new records and a **live search in the media pool and the linkmap** – always limited to
what the logged-in user may open. Other addons add their own sources and domains.

## Requirements and installation

- REDAXO **5.18** or newer, PHP **8.2** or newer
- optional: YForm 4 or 5, yrewrite, Snippets, the work version plugin (structure/version)

Put the addon into `redaxo/src/addons/quickbar` (folder name `quickbar`), then install and activate it under AddOns.

The buttons appear for administrators and for users with the permission **`quickbar[]`** (Roles → General permissions).

Quickbar and [quick_navigation](https://github.com/FriendsOfREDAXO/quick_navigation) can run side by side. On
installation Quickbar takes over the favorites of quick_navigation (categories and addon pages) for every user who has
no Quickbar favorites yet.

## Command palette

**⌘K** (Mac) or **Ctrl+K** – or the magnifier in the top bar – opens the palette. Without input it shows the favorites,
the **recently opened** results (stored in the browser) and the **recently edited** articles; while typing it searches
live, grouped by source, with the matches highlighted.

| Key | Effect |
| --- | --- |
| ⌘K / Ctrl+K | open or close the palette |
| ↑ ↓ | select a result |
| Page ↑ / Page ↓ | previous / next group |
| ↵ | open |
| ⌘↵ / Ctrl+↵ / ⇧↵ | open in a new tab |
| → / ← | extra actions of the result (e.g. “Show in structure”, “View”) |
| ⌘D / Ctrl+D | add to or remove from the favorites |
| esc | close the source selection, clear the input, then close |

Search a single source: either with the selection left of the search field (“All”, “Pages”, “Media” …, the prefix is
shown next to it) or by typing the prefix. A number finds the article with this ID.

| Prefix | Source |
| --- | --- |
| `f:` | favorites |
| `>` | commands – see below |
| `w:` | unpublished – pages whose work version differs from the live version (only with the work version plugin) |
| `p:` | backend pages (including subpages of addons) |
| `a:` | articles and categories – by name or ID |
| `m:` | media pool – media by title and file name (with thumbnail) and media categories |
| `s:` | snippets – translations and snippets (only with the Snippets addon) |
| `y:` | YForm records – text fields of all tables the user may view, or the ID (only with YForm) |
| `u:` | users (only with permission for the user management) |

Media pool results open in the media pool window of REDAXO 5.

### Favorites

Every user has their own favorites – stored on the server, so the same in every browser. The **star in the top bar** is
filled when the current page is a favorite; a click opens the favorites with “Remember this page” or “Remembered –
remove”. In the palette, the star on a result or **⌘D / Ctrl+D** adds a favorite, the command **“Remember this page”**
(`>`) adds the current page. The address is stored without security token; commands with a token such as “Clear cache”
cannot be added.

### Snippets

With the [Snippets](https://github.com/FriendsOfREDAXO/snippets) addon the palette (prefix `s:`) searches

- **translations** (`rex_snippets_string` and `rex_snippets_string_value`): by key and by text in all languages. The
  title is the text in the user's backend language (otherwise in the start language), the second line the key. The
  result opens the translations filtered by the key (`snippets/translations&search=<key>`).
- **snippets** (`rex_snippets_snippet`): by key, title, description and content. With edit permission the result opens
  the form of the snippet, otherwise the overview filtered by the key.

Permissions as in the Snippets addon: translations only with `snippets[translate]` or `snippets[admin]`, snippets with
`snippets[viewer]`, `snippets[editor]` or `snippets[admin]`; only editors edit, PHP snippets only with
`snippets[admin]`. In addition, the backend page has to be accessible for the user.

### Unpublished

With the work version plugin (structure/version) the palette lists pages whose work version differs from the live
version – slices, order or content, “new” for pages without a live version. Without input the latest ones are shown in
the palette, `w:` shows all.

### Commands

With `>` the palette shows commands; matching ones also appear in the normal search – only if the user may run them:

- new article / new category – in the current category (otherwise top level)
- upload media (in the media pool window)
- new record for every YForm table with edit permission
- admins only: edit table structure (YForm), new user, clear cache

An addon adds more commands with the extension point `QUICKBAR_COMMANDS` (list of `Item`, the search in the parameter
`query`, permissions via `$query->user`):

```php
use Klxm\Quickbar\Item;

rex_extension::register('QUICKBAR_COMMANDS', static function (rex_extension_point $ep): array {
    $commands = $ep->getSubject();
    if ($ep->getParam('query')->user->isAdmin()) {
        $commands[] = new Item('Regenerate sitemap', rex_url::backendPage('seo/sitemap', ['func' => 'generate'], false), icon: 'rex-icon fa-sitemap');
    }

    return $commands;
});
```

## Structure tree

The button next to the star opens the structure as a tree – expanded down to the current article or category. Sublevels
load on expanding. With several languages, switch at the top. Users with access to parts of the structure only see their
mount points. The search field at the top searches the whole structure (name or ID).

Keyboard: ↓ moves from the search field into the tree; in the tree ↑ ↓, → expand, ← collapse, Home/End, ↵ open (⌘↵ new
tab), a letter jumps to the next entry starting with it, esc closes.

## YForm

With YForm another button appears in the top bar: it lists the tables the user may view, “+” creates a new record
directly (only with edit permission), and “Search records” opens the palette with `y:`.

## Media pool

In REDAXO 5 the media pool is a separate window. Quickbar extends its search field:

- **live search** with thumbnail, file name, category and size; ↑ ↓ select, ↵ opens the medium
- **recently edited** on a click into the empty search field
- **pick** in the selection mode of a media field or media list, with the allowed file types of the field
- **sorting** of the list: newest first, file name or title (remembered)
- **paging** in the detail view with ‹ › or ← →, in the order of the list

If the user has quick_navigation (permission `quick_navigation[]`), this part stays off – quick_navigation brings its
own search, sorting and paging there.

## Linkmap

The classic linkmap gets a search field at the top: articles and categories by name or ID, with path, in the language of
the linkmap and according to the user's permissions. In selection mode ↵ or “pick” takes over the article directly.
Addons that replace the linkmap with their own page get no search field.

## Permissions

Searching runs through API functions (read-only, favorites with CSRF token). Quickbar only loads for logged-in users with
`quickbar[]` or admin rights, not on the two-factor verification page. Every source checks on its own:

- **pages:** `rex_be_page::checkPermission()` – like the navigation; hidden pages and popups stay out (except the media
  pool)
- **structure, tree, unpublished:** category permissions (`rex_structure_perm`, mount points) and language permissions
- **media:** media pool permissions per category (`rex_media_perm`)
- **snippets:** see above
- **YForm:** view or edit permission per table; “+” only with edit permission
- **users:** permission `users[]`; administrators only appear for administrators
- **commands:** the matching permission per command; YForm table manager, new user and clear cache for admins only

## Custom sources

A source implements `Klxm\Quickbar\Provider` and is registered in the `boot.php` of your addon:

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
        // permissions first – only return what the user may open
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
// boot.php of your addon
if (rex::isBackend() && rex_addon::get('quickbar')->isAvailable()) {
    Klxm\Quickbar\Quickbar::register('news', NewsProvider::class, priority: 40, prefix: 'n');
}
```

- `Quickbar::register(key, provider, priority, prefix, limit)` – `provider` as object or class name (instantiated on
  search). `priority` orders the groups (favorites 110, pages 100, commands 95, unpublished 92, structure 90, media 80,
  snippets 70, YForm 60, users 50), the same `key` replaces an existing source, `prefix` is the shortcut, `limit` the
  number of results without prefix (default 6).
- `Quickbar::unregister('users')` turns off a built-in source – also one that is registered later.
- To register right before the search (e.g. depending on the configuration), use the extension point
  `QUICKBAR_PROVIDERS`; it is triggered once before the first search (subject: the registered keys).
- `Query` – `term`, `words`, `user` (`rex_user`), `limit`, `scoped`, `isEmpty()`, `isId()`, `like()` (ready pattern for SQL
  `LIKE`) and `score()` for the order (0 = no match).
- `Item` – title, address, second line, icon or thumbnail, badge, extra actions, `popup` (open the address in the media
  pool window); `score` orders within the group.

If a source throws an exception, only its group is missing (shown in debug mode, logged otherwise).

## Domains

With yrewrite Quickbar knows the domains by itself. From two domains on, the structure tree shows a selection at the top
(preselected is the domain of the current page); the tree then starts at the mount category of the domain. In the
palette, articles and categories carry the domain as a badge.

An addon adds more domains with the extension point `QUICKBAR_DOMAINS`:

```php
use Klxm\Quickbar\Domain\Domain;

rex_extension::register('QUICKBAR_DOMAINS', static function (rex_extension_point $ep): array {
    $domains = $ep->getSubject();
    $domains[] = new Domain('example', 'example.com', 12, 'https://example.com/');

    return $domains;
});
```

## Differences to the REDAXO 6 version

- Installed as an addon via the installer or as a folder, `package.yml` instead of a Composer package; permission
  `quickbar[]`.
- Sources are registered with `Quickbar::register()` – there is no `#[AsQuickbarProvider]` attribute and no class
  discovery.
- Extension points by name: `QUICKBAR_COMMANDS`, `QUICKBAR_DOMAINS`, `QUICKBAR_PROVIDERS` instead of classes.
- yrewrite domains are built in.
- **Not included:** “My settings” (colors, font size, buttons by meaning, light/dark from the top bar) – REDAXO 5 has no
  token system for this; light/dark is set in the profile as usual.
- **New:** the Snippets source (translations and snippets).
- The media pool and “Upload media” open in the media pool window; picking also works for media lists.
- The media pool extension stays off while quick_navigation is active for the user.
- Tests: unit tests only (without REDAXO); the integration tests of the REDAXO 6 version are missing.

## Technology

- buttons in the meta navigation of the top bar (extension point `META_NAVI`) – light, dark and in the narrow view
- `<dialog>` with ARIA combobox and listbox, tree as ARIA tree, screen reader announcements, `prefers-reduced-motion`
- colors via own tokens following the light and dark mode of REDAXO 5
- no inline scripts, styles or handlers (Content Security Policy)

## Tests

The unit tests (search relevance, favorite addresses) run without REDAXO:

```bash
composer install
vendor/bin/phpunit
```

## Author

**Thomas Skerbis** ([skerbis](https://github.com/skerbis)) for [KLXM Crossmedia](https://klxm.de)

## License

MIT, see [LICENSE](LICENSE).
