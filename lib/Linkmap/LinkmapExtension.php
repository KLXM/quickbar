<?php

namespace Klxm\Quickbar\Linkmap;

use rex_be_controller;
use rex_clang;
use rex_extension;
use rex_extension_point;
use rex_i18n;
use rex_request;
use rex_url;

use function json_encode;
use function rex_escape;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/**
 * Linkmap: search field with live search below the title (articles by name or ID, without input the recently edited
 * ones, "select" when opened from a link field) – the same UI as in the media pool (assets/media-search.js).
 */
final class LinkmapExtension
{
    public static function boot(): void
    {
        rex_extension::register('PAGE_TITLE_SHOWN', static function (rex_extension_point $ep): string {
            if ('linkmap' !== rex_be_controller::getCurrentPage()) {
                return (string) $ep->getSubject();
            }

            return $ep->getSubject() . self::search();
        });
    }

    private static function search(): string
    {
        $languageId = rex_request::request('clang', 'int', 0);
        $config = [
            'url' => rex_url::backendController(LinkmapApi::getUrlParams(), false),
            'opener' => rex_request::request('opener_input_field', 'string', ''),
            'linkmap' => true,
            'language' => rex_clang::exists($languageId) ? $languageId : rex_clang::getStartId(),
            'languageParam' => 'qn_language',
            'i18n' => [
                'recent' => rex_i18n::msg('quickbar_recent_edits'),
                'results' => rex_i18n::msg('quickbar_results'),
                'empty' => rex_i18n::msg('quickbar_empty'),
                'pick' => rex_i18n::msg('quickbar_media_pick'),
            ],
        ];
        $label = rex_i18n::msg('quickbar_linkmap_search');

        return '<search class="qn-linkmap-search"><div class="input-group">'
            . '<span class="input-group-addon"><i class="rex-icon rex-icon-search" aria-hidden="true"></i></span>'
            . '<input class="form-control" type="search" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"'
            . ' placeholder="' . rex_escape($label) . '" aria-label="' . rex_escape($label) . '"'
            . ' data-qn-media="' . rex_escape(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) . '">'
            . '</div></search>';
    }
}
