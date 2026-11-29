<?php

namespace Klxm\Quickbar\Provider;

use Klxm\Quickbar\Action;
use Klxm\Quickbar\AsQuickbarProvider;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Media\MediaFinder;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use Override;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\MediaPool\MediaCategory;
use Redaxo\Core\MediaPool\MediaPoolPermission;
use Redaxo\Core\Translation\I18n;

use function implode;

/** Files in the media pool – by file name or title, without input the newest */
#[AsQuickbarProvider('media', priority: 80, prefix: 'm')]
final class MediaProvider implements Provider
{
    #[Override]
    public function label(?Query $query = null): string
    {
        return I18n::msg('quickbar_group_media');
    }

    #[Override]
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
            $score = $query->score($media->title ?: $media->fileName, $media->fileName, $media->originalFileName);
            if (0 === $score) {
                continue;
            }
            $category = $media->categoryId ? MediaCategory::get($media->categoryId) : null;

            yield new Item(
                title: $media->title ?: $media->fileName,
                url: Url::backendPage('mediapool/media', ['file_id' => $media->id, 'rex_file_category' => $media->categoryId ?? 0]),
                meta: ($media->title ? $media->fileName . ' · ' : '') . ($category->name ?? I18n::msg('quickbar_media_root')),
                icon: 'rex-icon rex-icon-media',
                badge: $media->getFormattedSize(),
                actions: [new Action(I18n::msg('quickbar_action_view'), $media->getUrl(), 'rex-icon rex-icon-external-link', true)],
                thumbnail: MediaFinder::thumbnail($media),
                score: $score,
            );
        }
    }

    /** @return iterable<Item> */
    private function categories(Query $query): iterable
    {
        $user = $query->user;
        $perm = $user->getComplexPerm('media');
        $rows = Sql::factory()->getArray('SELECT id FROM rex_media_category WHERE name LIKE ? ORDER BY name LIMIT 30', [$query->like()]);
        foreach ($rows as $row) {
            $category = MediaCategory::get((int) $row['id']);
            if (!$category || (!$user->admin && (!$perm instanceof MediaPoolPermission || !$perm->hasCategoryPerm($category->id)))) {
                continue;
            }
            $trail = [];
            foreach ($category->path as $parentId) {
                if ($parent = MediaCategory::get($parentId)) {
                    $trail[] = $parent->name;
                }
            }
            $score = $query->score($category->name, implode(' ', $trail));
            if ($score > 0) {
                yield new Item(
                    title: $category->name,
                    url: Url::backendPage('mediapool/media', ['rex_file_category' => $category->id]),
                    meta: I18n::msg('quickbar_media_category') . ($trail ? ' · ' . implode(' › ', $trail) : ''),
                    icon: 'rex-icon rex-icon-media-category',
                    score: $score + 50,
                );
            }
        }
    }
}
