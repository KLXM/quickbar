<?php

namespace Klxm\Quickbar\Provider;

use Klxm\Quickbar\Action;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Media\MediaFinder;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use rex;
use rex_i18n;
use rex_media_category;
use rex_sql;
use rex_url;

use function implode;

/** Files in the media pool – by file name or title, without input the newest */
final class MediaProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('quickbar_group_media');
    }

    public function search(Query $query): iterable
    {
        // without input only when explicitly searching the media pool ("m:")
        if ($query->isEmpty() && !$query->scoped) {
            return;
        }
        $term = $query->isEmpty() ? '' : $query->words[0];

        // media categories – lead to the list in the media pool
        if (!$query->isEmpty() && MediaFinder::allowed($query->user)) {
            yield from $this->categories($query);
        }

        foreach (MediaFinder::find($query->user, $term, [], $query->isEmpty() ? $query->limit : 60) as $media) {
            $title = MediaFinder::title($media);
            $score = $query->score($title, $media->getFileName(), (string) $media->getOriginalFileName());
            if (0 === $score) {
                continue;
            }
            $category = $media->getCategoryId() ? rex_media_category::get($media->getCategoryId()) : null;
            $hasTitle = $title !== $media->getFileName();

            yield new Item(
                title: $title,
                url: rex_url::backendPage('mediapool/media', ['file_id' => $media->getId(), 'rex_file_category' => $media->getCategoryId()], false),
                meta: ($hasTitle ? $media->getFileName() . ' · ' : '') . ($category?->getName() ?? rex_i18n::msg('quickbar_media_root')),
                icon: 'rex-icon rex-icon-media',
                badge: $media->getFormattedSize(),
                actions: [new Action(rex_i18n::msg('quickbar_action_view'), $media->getUrl(), 'rex-icon rex-icon-external-link', true)],
                thumbnail: MediaFinder::thumbnail($media),
                score: $score,
                popup: true,
            );
        }
    }

    /** @return iterable<Item> */
    private function categories(Query $query): iterable
    {
        $user = $query->user;
        $rows = rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTable('media_category') . ' WHERE name LIKE ? ORDER BY name LIMIT 30', [$query->like()]);
        foreach ($rows as $row) {
            $category = rex_media_category::get((int) $row['id']);
            if (!$category || !MediaFinder::mayCategory($user, $category->getId())) {
                continue;
            }
            $trail = [];
            foreach ($category->getPathAsArray() as $parentId) {
                if ($parentId !== $category->getId() && $parent = rex_media_category::get($parentId)) {
                    $trail[] = $parent->getName();
                }
            }
            $score = $query->score($category->getName(), implode(' ', $trail));
            if ($score > 0) {
                yield new Item(
                    title: $category->getName(),
                    url: rex_url::backendPage('mediapool/media', ['rex_file_category' => $category->getId()], false),
                    meta: rex_i18n::msg('quickbar_media_category') . ($trail ? ' · ' . implode(' › ', $trail) : ''),
                    icon: 'rex-icon rex-icon-media-category',
                    score: $score + 50,
                    popup: true,
                );
            }
        }
    }
}
