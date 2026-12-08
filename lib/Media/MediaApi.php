<?php

namespace Klxm\Quickbar\Media;

use Klxm\Quickbar\SearchApi;
use rex_api_function;
use rex_api_result;
use rex_i18n;
use rex_media_category;
use rex_request;
use rex_url;

use function array_filter;
use function array_map;
use function array_values;
use function explode;
use function mb_substr;
use function preg_match;
use function trim;

/**
 * Live search in the media pool (read-only): index.php?rex-api-call=quickbar_media&q=…&types=jpg,png&opener=REX_MEDIA_1.
 *
 * Without q the recently edited media. With opener every result carries the file name to select.
 */
final class MediaApi extends rex_api_function
{
    public function execute(): rex_api_result
    {
        $user = SearchApi::user();
        $term = trim(mb_substr(rex_request::get('q', 'string', ''), 0, 100));
        $typesParam = rex_request::get('types', 'string', '');
        $types = array_values(array_filter(array_map('trim', explode(',', $typesParam))));
        $opener = rex_request::get('opener', 'string', '');
        $opener = 1 === preg_match('{^[A-Za-z]+[\w\-\:\.]*$}', $opener) ? $opener : '';

        // parameters that keep the media pool in "select" mode
        $args = array_filter([
            'opener_input_field' => $opener ?: null,
            'args' => $types ? ['types' => $typesParam] : null,
        ]);

        $items = [];
        foreach (MediaFinder::find($user, $term, $types, 12) as $media) {
            $category = $media->getCategoryId() ? rex_media_category::get($media->getCategoryId()) : null;
            $title = MediaFinder::title($media);
            $items[] = [
                'title' => $title,
                'file' => $media->getFileName(),
                'meta' => ($title !== $media->getFileName() ? $media->getFileName() . ' · ' : '') . ($category?->getName() ?? rex_i18n::msg('quickbar_media_root')) . ' · ' . $media->getFormattedSize(),
                'thumbnail' => MediaFinder::thumbnail($media),
                'url' => rex_url::backendPage('mediapool/media', ['file_id' => $media->getId(), 'rex_file_category' => $media->getCategoryId()] + $args, false),
                'pick' => '' !== $opener ? $media->getFileName() : null,
                'pickLabel' => $title,
            ];
        }

        SearchApi::json(['recent' => '' === $term, 'items' => $items]);
    }
}
