<?php

namespace Klxm\Quickbar\Media;

use Redaxo\Core\MediaManager\MediaManager;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\MediaPool\MediaHandler;
use Redaxo\Core\MediaPool\MediaPoolPermission;
use Redaxo\Core\Security\User;
use Redaxo\Core\Util\Pager;

use function array_map;
use function count;
use function in_array;
use function rawurlencode;
use function strtolower;

/** Searches media or returns the recently edited ones – only from categories the user may access */
final class MediaFinder
{
    private const array IMAGES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    public static function allowed(User $user): bool
    {
        $perm = $user->getComplexPerm('media');

        return $user->admin || ($perm instanceof MediaPoolPermission && $perm->hasMediaPerm());
    }

    /**
     * @param list<string> $types file extensions (empty = all)
     * @return list<Media>
     */
    public static function find(User $user, string $term, array $types = [], int $limit = 12): array
    {
        if (!self::allowed($user)) {
            return [];
        }
        $perm = $user->getComplexPerm('media');

        // the core's search: file name, original name, title and all text meta fields; several words must all match,
        // `type:jpg,png` filters by extension – the same hits as the media pool's list
        $filter = [];
        if ('' !== $term) {
            $filter['term'] = $term;
        }
        if ($types) {
            $filter['types'] = array_map(strtolower(...), $types);
        }
        $found = MediaHandler::getList($filter, [['updatedate', 'DESC']], new Pager(300, 'qn_media_cursor'));

        $list = [];
        foreach ($found as $media) {
            if (!$user->admin && (!$perm instanceof MediaPoolPermission || !$perm->hasCategoryPerm($media->categoryId ?: null))) {
                continue;
            }
            $list[] = $media;
            if (count($list) >= $limit) {
                break;
            }
        }

        return $list;
    }

    /** Thumbnail for images, otherwise null */
    public static function thumbnail(Media $media): ?string
    {
        $ext = strtolower($media->getExtension());
        if (in_array($ext, self::IMAGES, true)) {
            return MediaManager::getUrl('rex_media_small', rawurlencode($media->fileName), $media->updateDate);
        }

        return 'svg' === $ext ? $media->getUrl() : null;
    }
}
