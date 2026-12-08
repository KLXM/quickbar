<?php

namespace Klxm\Quickbar\Provider;

use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use rex_be_controller;
use rex_be_page;
use rex_i18n;

use function array_values;
use function html_entity_decode;
use function implode;
use function in_array;
use function is_string;
use function str_starts_with;
use function strip_tags;
use function trim;

/** Backend pages and subpages the user may open */
final class PageProvider implements Provider
{
    /** Pages that do not belong in the search */
    private const SKIP = ['login', 'logout', 'credits', 'content', 'linkmap', 'setup', '2factor_auth_verify'];

    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('quickbar_group_pages');
    }

    public function search(Query $query): iterable
    {
        if ($query->isEmpty() && !$query->scoped) {
            return [];
        }
        // a page with subpages leads to the first subpage – each URL only once, the better match wins
        $items = [];
        foreach (rex_be_controller::getPages() as $page) {
            foreach ($this->walk($page, $query, [], null, false) as $item) {
                if (!isset($items[$item->url]) || $items[$item->url]->score < $item->score) {
                    $items[$item->url] = $item;
                }
            }
        }

        return array_values($items);
    }

    /**
     * @param list<string> $trail titles of the parent pages
     * @return iterable<Item>
     */
    private function walk(rex_be_page $page, Query $query, array $trail, ?string $icon, bool $popup): iterable
    {
        if ($page->isHidden() || in_array($page->getFullKey(), self::SKIP, true) || !$page->checkPermission($query->user)) {
            return;
        }
        // popups: only the media pool (opened in its window), others need an opener
        $popup = $popup || $page->isPopup();
        if ($popup && !str_starts_with($page->getFullKey(), 'mediapool')) {
            return;
        }
        $title = trim(html_entity_decode(strip_tags($page->getTitle())));
        if ('' === $title) {
            return;
        }
        $icon = $page->getIcon() ?? $icon;
        $href = $page->getHref();

        $score = $query->score($title, implode(' ', $trail), $page->getFullKey());
        if ($score > 0 && is_string($href) && '' !== $href) {
            yield new Item(
                title: $title,
                url: html_entity_decode($href),
                meta: $trail ? implode(' › ', $trail) : null,
                icon: $icon ?? 'rex-icon rex-icon-package-addon',
                score: $score + ($trail ? 0 : 50),
                popup: $popup,
            );
        }
        foreach ($page->getSubpages() as $sub) {
            yield from $this->walk($sub, $query, [...$trail, $title], $icon, $popup);
        }
    }
}
