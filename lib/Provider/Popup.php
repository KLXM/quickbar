<?php

namespace Klxm\Quickbar\Provider;

use function str_contains;

/** REDAXO 5 opens the media pool in its own window – URLs of its pages open there, too */
final class Popup
{
    public static function isMediaPool(string $url): bool
    {
        return str_contains($url, 'page=mediapool') || str_contains($url, 'page=mediapool%2F');
    }
}
