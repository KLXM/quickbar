<?php

namespace Klxm\Quickbar\Media;

use rex;
use rex_addon;
use rex_be_controller;
use rex_extension;
use rex_extension_point;
use rex_i18n;
use rex_request;
use rex_response;
use rex_url;

use function array_filter;
use function is_array;
use function is_string;
use function json_encode;
use function rex_escape;
use function str_contains;
use function str_starts_with;
use function str_replace;
use function time;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/**
 * Media pool: live search in the search field (without input the recently edited media, "select" when the pool was
 * opened from a media field), a toggle for sorting the list (newest, name, title) and paging in the detail view.
 *
 * Not active while quick_navigation offers its own live search, sorting and paging to the user (both would
 * modify the same field and query).
 */
final class MediaPoolExtension
{
    public const SORT = 'qn_media_sort';

    /** sort order → next one on click */
    private const NEXT = ['date' => 'name', 'name' => 'title', 'title' => 'date'];

    private const ORDER = [
        'date' => 'm.updatedate DESC',
        'name' => 'm.filename ASC',
        'title' => 'm.title IS NULL, m.title = "", m.title ASC, m.filename ASC',
    ];

    public static function boot(): void
    {
        $user = rex::getUser();
        if (null === $user || !MediaFinder::allowed($user) || self::quickNavigation()) {
            return;
        }

        // choose sort order via link, remember it in a cookie
        $chosen = rex_request::get(self::SORT, 'string', '');
        if (isset(self::NEXT[$chosen])) {
            rex_response::sendCookie(self::SORT, $chosen, ['expires' => time() + 31_536_000, 'samesite' => 'lax']);
            $_COOKIE[self::SORT] = $chosen;
        }

        rex_extension::register('MEDIA_LIST_TOOLBAR', static fn (rex_extension_point $ep): string => self::toolbar((string) $ep->getSubject()));
        rex_extension::register('MEDIA_LIST_QUERY', static function (rex_extension_point $ep): string {
            // with a unique secondary sort so that paging (MediaPager) uses the same order; the count query has no ORDER BY
            return str_replace(' ORDER BY m.updatedate DESC', ' ORDER BY ' . self::order() . ', m.id DESC', (string) $ep->getSubject());
        });
    }

    /** quick_navigation is active for this user (it brings its own media pool tools) */
    public static function quickNavigation(): bool
    {
        $user = rex::getUser();

        return null !== $user && rex_addon::get('quick_navigation')->isAvailable() && $user->hasPerm('quick_navigation[]');
    }

    /** ORDER BY of the current sort order */
    public static function order(): string
    {
        return self::ORDER[self::sort()];
    }

    private static function sort(): string
    {
        $sort = rex_request::cookie(self::SORT, 'string', 'date');

        return isset(self::NEXT[$sort]) ? $sort : 'date';
    }

    /** Opener field of a media widget ("select" mode), file types and the list parameters to keep in links */
    public static function opener(): string
    {
        return rex_request::request('opener_input_field', 'string', '');
    }

    public static function types(): string
    {
        $args = rex_request::request('args', 'array', []);

        return is_array($args) && is_string($args['types'] ?? null) ? $args['types'] : '';
    }

    /** @return array<string, mixed> */
    public static function keepParams(): array
    {
        return array_filter([
            'opener_input_field' => self::opener() ?: null,
            'args' => '' !== self::types() ? ['types' => self::types()] : null,
        ]);
    }

    /** Adds live search to the search field, sort button next to the search button, paging in the detail view */
    public static function toolbar(string $toolbar): string
    {
        $anchor = 'id="be_search-media-name"';
        if (!str_contains($toolbar, $anchor) || !str_starts_with((string) rex_be_controller::getCurrentPage(), 'mediapool')) {
            return $toolbar;
        }

        $config = [
            'url' => rex_url::backendController(MediaApi::getUrlParams(), false),
            'types' => self::types(),
            'opener' => self::opener(),
            'i18n' => [
                'recent' => rex_i18n::msg('quickbar_media_recent'),
                'results' => rex_i18n::msg('quickbar_results'),
                'empty' => rex_i18n::msg('quickbar_empty'),
                'pick' => rex_i18n::msg('quickbar_media_pick'),
            ],
        ];
        $toolbar = str_replace(
            $anchor,
            $anchor . ' autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" data-qn-media="'
                . rex_escape(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) . '"',
            $toolbar,
        );

        // detail view: paging instead of sorting
        $fileId = rex_request::request('file_id', 'int', 0);
        if ($fileId > 0) {
            return MediaPager::render($fileId, self::order()) . $toolbar;
        }

        // sorting: link to the same list with the next sort order
        $sort = self::sort();
        $next = self::NEXT[$sort];
        $url = rex_url::currentBackendPage(array_filter([
            'rex_file_category' => rex_request::request('rex_file_category', 'int', 0) ?: null,
            'media_name' => rex_request::request('media_name', 'string', '') ?: null,
            self::SORT => $next,
        ]) + self::keepParams());
        $icon = ['date' => 'fa-arrow-down-wide-short', 'name' => 'fa-arrow-down-a-z', 'title' => 'fa-heading'][$sort];
        $label = rex_i18n::msg('quickbar_media_sort_' . $sort) . ' – ' . rex_i18n::msg('quickbar_media_sort_next', rex_i18n::msg('quickbar_media_sort_' . $next));
        $button = '<a class="btn btn-default qn-media-sort" href="' . $url . '" title="' . rex_escape($label) . '">'
            . '<i class="rex-icon fa-solid ' . $icon . '" aria-hidden="true"></i><span class="sr-only">' . rex_escape($label) . '</span></a>';

        return str_replace('<button class="btn btn-search" type="submit">', $button . '<button class="btn btn-search" type="submit">', $toolbar);
    }
}
