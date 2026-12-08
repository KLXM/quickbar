<?php

namespace Klxm\Quickbar\Provider;

use Klxm\Quickbar\Favorites;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use rex_i18n;

use function array_reverse;

/** The user's favorites – at the top without input, newest first */
final class FavoriteProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('quickbar_group_favorites');
    }

    public function search(Query $query): iterable
    {
        foreach (array_reverse(Favorites::all($query->user)) as $favorite) {
            $score = $query->score($favorite['title'], (string) $favorite['meta']);
            if ($score > 0) {
                yield new Item(
                    title: $favorite['title'],
                    url: $favorite['url'],
                    meta: $favorite['meta'],
                    icon: $favorite['icon'] ?? 'rex-icon fa-solid fa-star',
                    score: $score,
                    popup: Popup::isMediaPool($favorite['url']),
                );
            }
        }
    }
}
