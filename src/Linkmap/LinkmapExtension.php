<?php

namespace Klxm\Quickbar\Linkmap;

use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Backend\ExtensionPoint\BackendPageAfterTitle;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Translation\I18n;

use function in_array;
use function json_encode;
use function Redaxo\Core\View\escape;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/**
 * Linkmap: search field with live search above the category navigation (articles by name or ID, without input the
 * recently edited ones, "select" in picker mode) – the same UI as in the media pool (assets/media-search.js).
 */
final class LinkmapExtension
{
    public static function boot(): void
    {
        Extension::register(BackendPageAfterTitle::class, static function (BackendPageAfterTitle $ep): string {
            if ('linkmap' !== Controller::getCurrentPage()) {
                return (string) $ep->subject;
            }

            return $ep->subject . self::search();
        });
    }

    private static function search(): string
    {
        $picker = Request::request('picker', 'string', '');
        $languageId = Request::request('language', 'int', 0);
        $config = [
            'url' => Url::backendController(LinkmapApi::getUrlParams()),
            'picker' => in_array($picker, ['single', 'multiple'], true) ? $picker : '',
            'language' => Language::exists($languageId) ? $languageId : Language::getStartId(),
            'languageParam' => 'qn_language',
            'i18n' => [
                'recent' => I18n::msg('quickbar_recent_edits'),
                'results' => I18n::msg('quickbar_results'),
                'empty' => I18n::msg('quickbar_empty'),
                'pick' => I18n::msg('quickbar_media_pick'),
            ],
        ];
        $label = I18n::msg('quickbar_linkmap_search');

        return '<search class="qn-linkmap-search"><div class="rex-input-group">'
            . '<span class="rex-input-group-text"><i class="rex-icon rex-icon-search" aria-hidden="true"></i></span>'
            . '<input class="rex-input" type="search" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"'
            . ' placeholder="' . escape($label) . '" aria-label="' . escape($label) . '"'
            . ' data-qn-media="' . escape(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) . '">'
            . '</div></search>';
    }
}
