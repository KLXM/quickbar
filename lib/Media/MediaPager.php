<?php

namespace Klxm\Quickbar\Media;

use rex;
use rex_i18n;
use rex_media;
use rex_request;
use rex_sql;
use rex_url;

use function array_column;
use function array_fill;
use function array_filter;
use function array_map;
use function array_search;
use function count;
use function explode;
use function implode;
use function rex_escape;
use function strtolower;
use function trim;

/**
 * Paging in the detail view of a medium: previous/next medium in list order (category, allowed file types,
 * sorting). ← and → page as well (assets/media-search.js).
 */
final class MediaPager
{
    public static function render(int $fileId, string $orderBy): string
    {
        $user = rex::getUser();
        $sql = rex_sql::factory();
        $row = $sql->getArray('SELECT filename FROM ' . rex::getTable('media') . ' WHERE id = ?', [$fileId]);
        $media = $row ? rex_media::get((string) $row[0]['filename']) : null;
        if (null === $user || !$media instanceof rex_media) {
            return '';
        }
        $category = rex_request::request('rex_file_category', 'int', -1);
        $category = $category >= 0 ? $category : $media->getCategoryId();
        if (!MediaFinder::mayCategory($user, $category)) {
            return '';
        }

        // same selection as the list
        $types = array_filter(array_map(static fn (string $t) => strtolower(trim($t)), explode(',', MediaPoolExtension::types())));
        $where = 'm.category_id = ?';
        $params = [$category];
        if ($types) {
            $where .= ' AND LOWER(SUBSTRING_INDEX(m.filename, ".", -1)) IN (' . implode(',', array_fill(0, count($types), '?')) . ')';
            foreach ($types as $type) {
                $params[] = $type;
            }
        }
        $rows = $sql->getArray('SELECT m.id, m.filename FROM ' . rex::getTable('media') . ' m WHERE ' . $where . ' ORDER BY ' . $orderBy . ', m.id DESC', $params);
        $ids = array_map('intval', array_column($rows, 'id'));
        $files = array_column($rows, 'filename', 'id');

        $index = array_search($media->getId(), $ids, true);
        if (false === $index || count($ids) < 2) {
            return '';
        }

        $args = ['rex_file_category' => $category] + MediaPoolExtension::keepParams();

        $link = static function (?int $id, string $rel) use ($args, $files): string {
            $label = rex_i18n::msg('prev' === $rel ? 'quickbar_media_prev' : 'quickbar_media_next');
            $icon = '<i class="rex-icon fa-solid ' . ('prev' === $rel ? 'fa-chevron-left' : 'fa-chevron-right') . '" aria-hidden="true"></i>';
            $neighbor = null !== $id ? rex_media::get((string) $files[$id]) : null;
            if (!$neighbor) {
                return '<span class="btn btn-default qn-media-pager-step" aria-disabled="true">' . $icon . '<span class="sr-only">' . rex_escape($label) . '</span></span>';
            }
            $name = MediaFinder::title($neighbor);
            $thumb = MediaFinder::thumbnail($neighbor);

            return '<a class="btn btn-default qn-media-pager-step" rel="' . $rel . '" data-qn-pager="' . $rel . '" href="'
                . rex_url::currentBackendPage(['file_id' => $neighbor->getId()] + $args) . '" aria-label="' . rex_escape($label . ': ' . $name) . '">'
                . $icon
                . '<span class="qn-media-peek" aria-hidden="true">'
                . (null !== $thumb ? '<img src="' . rex_escape($thumb) . '" alt="" loading="lazy">' : '<i class="rex-icon rex-icon-media"></i>')
                . '<span>' . rex_escape($name) . '</span></span></a>';
        };

        return '<nav class="qn-media-pager" aria-label="' . rex_escape(rex_i18n::msg('quickbar_media_pager')) . '">'
            . $link($ids[$index - 1] ?? null, 'prev')
            . '<span class="qn-media-pager-pos">' . ($index + 1) . ' / ' . count($ids) . '</span>'
            . $link($ids[$index + 1] ?? null, 'next')
            . '</nav>';
    }
}
