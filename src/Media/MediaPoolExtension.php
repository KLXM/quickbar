<?php

namespace Klxm\Quickbar\Media;

use Redaxo\Core\Core;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Asset;

/**
 * Media pool: live search in the core's search field (without input the recently edited media, "select" in picker
 * mode). The core sorts and pages the list itself; assets/media-search.js finds the field, also in the overlay, and
 * takes picker mode, types and language from the hidden fields of its form.
 */
final class MediaPoolExtension
{
    public static function boot(): void
    {
        if (!MediaFinder::allowed(Core::requireUser())) {
            return;
        }

        Asset::setJsProperty('quickbar_media', [
            'url' => Url::backendController(MediaApi::getUrlParams()),
            'i18n' => [
                'recent' => I18n::msg('quickbar_media_recent'),
                'results' => I18n::msg('quickbar_results'),
                'empty' => I18n::msg('quickbar_empty'),
                'pick' => I18n::msg('quickbar_media_pick'),
            ],
        ]);
    }
}
