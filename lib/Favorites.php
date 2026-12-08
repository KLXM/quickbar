<?php

namespace Klxm\Quickbar;

use rex_addon;
use rex_be_controller;
use rex_category;
use rex_clang;
use rex_i18n;
use rex_config;
use rex_url;
use rex_user;

use function array_filter;
use function array_slice;
use function array_values;
use function count;
use function ctype_digit;
use function explode;
use function http_build_query;
use function implode;
use function is_array;
use function is_string;
use function mb_substr;
use function parse_str;
use function parse_url;
use function str_ends_with;
use function str_starts_with;
use function strip_tags;
use function substr;
use function trim;

/**
 * Favorites per user (addon config, key "favorites.<id>") – backend URLs with title, second line and icon.
 * The URL is stored without security token and messages.
 */
final class Favorites
{
    public const MAX = 60;

    /** Parameters that are not part of the URL (token, messages after saving) */
    private const DROP = ['_csrf_token', 'rex-api-call', 'msg', 'info', 'warning', 'saved', 'qn_media_sort', 'buster'];

    /** @return list<array{url: string, title: string, meta: ?string, icon: ?string}> */
    public static function all(rex_user $user): array
    {
        return self::read(self::addon()->getConfig(self::key($user->getId()), []));
    }

    /** @return array<string, true> normalized URLs */
    public static function urls(rex_user $user): array
    {
        $urls = [];
        foreach (self::all($user) as $favorite) {
            $urls[$favorite['url']] = true;
        }

        return $urls;
    }

    /**
     * Adds or removes a favorite.
     *
     * @return bool whether the URL is now a favorite
     */
    public static function toggle(rex_user $user, string $url, string $title, ?string $meta, ?string $icon): bool
    {
        $url = self::normalize($url);
        if (null === $url) {
            return false;
        }
        $list = self::all($user);
        $kept = array_values(array_filter($list, static fn (array $f) => $f['url'] !== $url));
        $added = count($kept) === count($list);
        if ($added) {
            $kept[] = self::entry($url, $title, $meta, $icon);
        }
        self::addon()->setConfig(self::key($user->getId()), array_slice($kept, -self::MAX));

        return $added;
    }

    /**
     * URL of a backend page in canonical form ("index.php?page=…"), without token; null for anything else (website,
     * external URLs, scripts).
     */
    public static function normalize(string $url): ?string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host'])) {
            // absolute URLs only if they point to the backend – the palette sends relative ones
            if (!is_array($parts) || !isset($parts['path']) || !str_ends_with($parts['path'], '/redaxo/index.php')) {
                return null;
            }
        }
        $path = $parts['path'] ?? '';
        if ('' !== $path && 'index.php' !== $path && !str_ends_with($path, '/index.php')) {
            return null;
        }
        parse_str($parts['query'] ?? '', $query);
        if (!isset($query['page']) || !is_string($query['page']) || '' === $query['page']) {
            return null;
        }
        foreach (self::DROP as $param) {
            unset($query[$param]);
        }

        return 'index.php?' . http_build_query($query, '', '&');
    }

    /**
     * Takes over the favorites of quick_navigation for every user who has none in Quickbar yet:
     *  - quick_navigation_favs<id>: category IDs → the category in the structure
     *  - quick_navigation_addon_favs<id>: backend page keys → the page
     *
     * @return int number of imported favorites
     */
    public static function importQuickNavigation(): int
    {
        $previous = rex_config::get('quick_navigation');

        /** @var array<int, list<array{url: string, title: string, meta: ?string, icon: ?string}>> $byUser */
        $byUser = [];
        foreach (is_array($previous) ? $previous : [] as $key => $values) {
            $key = (string) $key;
            $pages = str_starts_with($key, 'quick_navigation_addon_favs');
            if (!$pages && !str_starts_with($key, 'quick_navigation_favs')) {
                continue;
            }
            $userId = substr($key, $pages ? 27 : 21);
            if (!ctype_digit($userId) || !is_array($values)) {
                continue;
            }
            foreach ($values as $value) {
                $entry = $pages ? self::fromPage((string) $value) : self::fromCategory((int) $value);
                if (null !== $entry) {
                    $byUser[(int) $userId][] = $entry;
                }
            }
        }

        $count = 0;
        foreach ($byUser as $userId => $entries) {
            if ([] !== self::read(self::addon()->getConfig(self::key($userId), []))) {
                continue; // Quickbar already has favorites for this user
            }
            $unique = [];
            foreach ($entries as $entry) {
                $unique[$entry['url']] ??= $entry;
            }
            self::addon()->setConfig(self::key($userId), array_slice(array_values($unique), -self::MAX));
            $count += count($unique);
        }

        return $count;
    }

    /** @return array{url: string, title: string, meta: ?string, icon: ?string}|null */
    private static function fromCategory(int $categoryId): ?array
    {
        if (0 === $categoryId) {
            return self::entry(rex_url::backendPage('structure', ['category_id' => 0, 'clang' => rex_clang::getStartId()], false), rex_i18n::msg('root_level'), null, 'rex-icon rex-icon-structure-root-level');
        }
        $category = rex_category::get($categoryId, rex_clang::getStartId());
        if (!$category) {
            return null;
        }
        $trail = [];
        foreach ($category->getParentTree() as $parent) {
            if ($parent->getId() !== $category->getId()) {
                $trail[] = $parent->getName();
            }
        }

        return self::entry(
            rex_url::backendPage('structure', ['category_id' => $categoryId, 'clang' => rex_clang::getStartId()], false),
            $category->getName(),
            $trail ? implode(' › ', $trail) : null,
            'rex-icon rex-icon-category',
        );
    }

    /** @return array{url: string, title: string, meta: ?string, icon: ?string}|null */
    private static function fromPage(string $pageKey): ?array
    {
        if ('' === trim($pageKey)) {
            return null;
        }
        $page = rex_be_controller::getPageObject($pageKey);
        if (null !== $page) {
            $title = trim(strip_tags($page->getTitle()));
            $icon = $page->getIcon();
        } else {
            // during the installation the backend pages are not prepared: read the page definition of the package
            [$title, $icon] = self::packagePage($pageKey);
            if ('' === $title) {
                return null; // the page no longer exists
            }
        }

        return self::entry(
            rex_url::backendPage($pageKey, [], false),
            '' !== $title ? $title : $pageKey,
            null,
            $icon ?: 'rex-icon rex-icon-package-addon',
        );
    }

    /** @return array{string, ?string} title and icon from package.yml ("page" with "subpages") */
    private static function packagePage(string $pageKey): array
    {
        $parts = explode('/', $pageKey);
        if (!rex_addon::exists($parts[0])) {
            return ['', null];
        }
        $page = rex_addon::get($parts[0])->getProperty('page');
        $titles = [];
        $icon = null;
        foreach ($parts as $i => $part) {
            if (0 < $i) {
                $page = is_array($page) && is_array($page['subpages'] ?? null) ? ($page['subpages'][$part] ?? null) : null;
            }
            if (!is_array($page)) {
                break;
            }
            $titles[] = rex_i18n::translate((string) ($page['title'] ?? $part));
            $icon = is_string($page['icon'] ?? null) ? $page['icon'] : $icon;
        }

        return [trim(strip_tags(implode(' › ', $titles))), $icon];
    }

    /** @return array{url: string, title: string, meta: ?string, icon: ?string} */
    private static function entry(string $url, string $title, ?string $meta, ?string $icon): array
    {
        return [
            'url' => self::normalize($url) ?? $url,
            'title' => mb_substr(trim($title) ?: $url, 0, 200),
            'meta' => null !== $meta && '' !== trim($meta) ? mb_substr(trim($meta), 0, 200) : null,
            'icon' => null !== $icon && '' !== trim($icon) ? mb_substr(trim($icon), 0, 100) : null,
        ];
    }

    /** @return list<array{url: string, title: string, meta: ?string, icon: ?string}> */
    private static function read(mixed $stored): array
    {
        $list = [];
        foreach (is_array($stored) ? $stored : [] as $f) {
            if (is_array($f) && is_string($f['url'] ?? null) && is_string($f['title'] ?? null)) {
                $list[] = [
                    'url' => $f['url'],
                    'title' => $f['title'],
                    'meta' => is_string($f['meta'] ?? null) ? $f['meta'] : null,
                    'icon' => is_string($f['icon'] ?? null) ? $f['icon'] : null,
                ];
            }
        }

        return $list;
    }

    private static function addon(): rex_addon
    {
        return rex_addon::get('quickbar');
    }

    private static function key(int $userId): string
    {
        return 'favorites.' . $userId;
    }
}
