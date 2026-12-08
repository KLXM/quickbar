<?php

namespace Klxm\Quickbar;

use rex_api_function;
use rex_api_result;
use rex_request;

use function array_column;
use function array_reverse;
use function in_array;

/**
 * Favorites (POST, with CSRF token):
 *  - with `url`, `title`, `meta`, `icon`: toggle the favorite
 *  - with `current`: only the list, plus whether this URL (the page of the star button) is a favorite
 *
 * Response {favorite: bool, current: bool, favorites: [{url, title, meta, icon}]} – newest first.
 */
final class FavoriteApi extends rex_api_function
{
    public function execute(): rex_api_result
    {
        $user = SearchApi::user();
        $url = rex_request::post('url', 'string', '');
        $favorite = false;
        if ('' !== $url) {
            $favorite = Favorites::toggle(
                $user,
                $url,
                rex_request::post('title', 'string', ''),
                rex_request::post('meta', 'string', '') ?: null,
                rex_request::post('icon', 'string', '') ?: null,
            );
        }
        $current = Favorites::normalize(rex_request::post('current', 'string', ''));
        $favorites = array_reverse(Favorites::all($user));

        SearchApi::json([
            'favorite' => $favorite,
            'current' => null !== $current && in_array($current, array_column($favorites, 'url'), true),
            'favorites' => $favorites,
        ]);
    }

    protected function requiresCsrfProtection(): bool
    {
        return true;
    }
}
