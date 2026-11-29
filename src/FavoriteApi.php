<?php

namespace Klxm\Quickbar;

use Override;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Core;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;

use function array_column;
use function array_reverse;
use function in_array;

/**
 * Favorites (POST):
 *  - with `url`, `title`, `meta`, `icon`: toggle the favorite
 *  - with `current`: only the list, plus whether this URL (the page of the star button) is a favorite
 *
 * Response {favorite: bool, current: bool, favorites: [{url, title, meta, icon}]} – newest first.
 */
#[AsApiFunction('quickbar_favorite')]
final class FavoriteApi extends ApiFunction
{
    #[Override]
    public function execute(): Result
    {
        $user = Core::requireUser();
        $url = Request::post('url', 'string', '');
        $favorite = false;
        if ('' !== $url) {
            $favorite = Favorites::toggle(
                $user,
                $url,
                Request::post('title', 'string', ''),
                Request::post('meta', 'string', '') ?: null,
                Request::post('icon', 'string', '') ?: null,
            );
        }
        $current = Favorites::normalize(Request::post('current', 'string', ''));
        $favorites = array_reverse(Favorites::all($user));

        Response::cleanOutputBuffers();
        Response::sendJson([
            'favorite' => $favorite,
            'current' => null !== $current && in_array($current, array_column($favorites, 'url'), true),
            'favorites' => $favorites,
        ]);
        exit;
    }
}
