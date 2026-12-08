<?php

namespace Klxm\Quickbar\Media;

use rex;
use rex_media;
use rex_media_manager;
use rex_media_perm;
use rex_sql;
use rex_user;

use function addcslashes;
use function array_fill;
use function class_exists;
use function count;
use function implode;
use function in_array;
use function rawurlencode;
use function strtolower;

/** Searches media or returns the recently edited ones – only from categories the user may access */
final class MediaFinder
{
    private const IMAGES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    public static function allowed(rex_user $user): bool
    {
        $perm = $user->getComplexPerm('media');

        return $user->isAdmin() || ($perm instanceof rex_media_perm && $perm->hasMediaPerm());
    }

    /** May the user open media of this category (0 = without category)? */
    public static function mayCategory(rex_user $user, int $categoryId): bool
    {
        $perm = $user->getComplexPerm('media');

        return $user->isAdmin() || ($perm instanceof rex_media_perm && $perm->hasCategoryPerm($categoryId));
    }

    /**
     * @param list<string> $types file extensions (empty = all)
     * @return list<rex_media>
     */
    public static function find(rex_user $user, string $term, array $types = [], int $limit = 12): array
    {
        if (!self::allowed($user)) {
            return [];
        }

        $where = [];
        $params = [];
        if ('' !== $term) {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $where[] = '(m.filename LIKE ? OR m.originalname LIKE ? OR m.title LIKE ?)';
            $params = [$like, $like, $like];
        }
        if ($types) {
            $where[] = 'LOWER(SUBSTRING_INDEX(m.filename, ".", -1)) IN (' . implode(',', array_fill(0, count($types), '?')) . ')';
            foreach ($types as $type) {
                $params[] = strtolower($type);
            }
        }
        $rows = rex_sql::factory()->getArray('
            SELECT m.filename FROM ' . rex::getTable('media') . ' m
            ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
            ORDER BY m.updatedate DESC LIMIT 300', $params);

        $list = [];
        foreach ($rows as $row) {
            $media = rex_media::get((string) $row['filename']);
            if (!$media instanceof rex_media || !self::mayCategory($user, $media->getCategoryId())) {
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
    public static function thumbnail(rex_media $media): ?string
    {
        $ext = strtolower($media->getExtension());
        if (in_array($ext, self::IMAGES, true) && class_exists(rex_media_manager::class)) {
            return rex_media_manager::getUrl('rex_media_small', rawurlencode($media->getFileName()), $media->getUpdateDate());
        }

        return 'svg' === $ext ? $media->getUrl() : null;
    }

    /** Title, otherwise the file name */
    public static function title(rex_media $media): string
    {
        return '' !== (string) $media->getTitle() ? (string) $media->getTitle() : $media->getFileName();
    }
}
