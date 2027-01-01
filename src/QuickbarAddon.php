<?php

namespace Klxm\Quickbar;

use Override;
use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Config;
use Redaxo\Core\Core;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\ExtensionPoint\ResponseOutputFilter;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Asset;

use function array_map;
use function is_array;
use function filemtime;
use function is_file;
use function json_encode;
use function preg_replace;
use function Redaxo\Core\View\escape;
use function str_contains;
use function str_replace;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/**
 * Quickbar: backend command palette – search button in the top bar, ⌘K/Ctrl+K everywhere.
 *
 * Sources: {@see Provider}, registered via {@see AsQuickbarProvider} or {@see Quickbar::register()}.
 */
final class QuickbarAddon extends Addon
{
    /** Position in the top bar before which the search button is placed */
    private const string ANCHOR = '<ul class="rex-topbar-meta">';

    #[Override]
    public function boot(): void
    {
        if (!Core::isBackend() || null === Core::getUser()) {
            return;
        }
        Asset::addCssFile($this->asset('quickbar.css'));
        Asset::addCssFile($this->asset('quickbar-themes.css'));
        Asset::addJsFile($this->asset('quickbar.js'), [Asset::JS_DEFERED => true]);
        Asset::addJsFile($this->asset('media-search.js'), [Asset::JS_DEFERED => true]);
        Media\MediaPoolExtension::boot();
        Linkmap\LinkmapExtension::boot();

        Extension::register(ResponseOutputFilter::class, function (ExtensionPoint $ep): string {
            $html = (string) $ep->subject;
            // look of the backend for this user – on <html>, so the page is drawn right away (no flicker)
            $attributes = Appearance::htmlAttributes(Core::requireUser());
            if ('' !== $attributes) {
                $html = (string) preg_replace('~<html\b~', '<html' . $attributes, $html, 1);
            }
            // own colour: hue and strength as custom properties in the head
            $style = Appearance::headStyle(Core::requireUser());
            if ('' !== $style && str_contains($html, '</head>')) {
                $html = (string) preg_replace('~</head>~', $style . '</head>', $html, 1);
            }
            if (!str_contains($html, self::ANCHOR)) {
                return $html;
            }

            return str_replace(self::ANCHOR, $this->trigger() . self::ANCHOR, $html);
        });
    }

    /**
     * Imports the settings of the predecessor quick_navigation (user favorites) once, as long as Quickbar has not
     * stored anything itself. Runs on every `console migrate`.
     */
    #[Override]
    public function install(): void
    {
        $previous = Config::get('quick_navigation');
        if (!is_array($previous) || [] === $previous || $this->hasConfig()) {
            return;
        }
        $this->setConfig($previous);
    }

    /** Search button; the script builds the palette when first opened */
    private function trigger(): string
    {
        $user = Core::requireUser();
        $config = [
            'url' => Url::backendController(SearchApi::getUrlParams()),
            'favoriteUrl' => Url::backendController(FavoriteApi::getUrlParams()),
            'storage' => 'quickbar:' . Core::getProject()->instanceName . ':' . $user->id,
            'prefixes' => Quickbar::prefixes(),
            'i18n' => [
                'label' => I18n::msg('quickbar_label'),
                'placeholder' => I18n::msg('quickbar_placeholder'),
                'recent' => I18n::msg('quickbar_recent'),
                'empty' => I18n::msg('quickbar_empty'),
                'loading' => I18n::msg('quickbar_loading'),
                'error' => I18n::msg('quickbar_error'),
                'open' => I18n::msg('quickbar_hint_open'),
                'newTab' => I18n::msg('quickbar_hint_new_tab'),
                'actions' => I18n::msg('quickbar_hint_actions'),
                'close' => I18n::msg('quickbar_hint_close'),
                'favorite' => I18n::msg('quickbar_hint_favorite'),
                'favoriteAdd' => I18n::msg('quickbar_favorite_add'),
                'favoriteRemove' => I18n::msg('quickbar_favorite_remove'),
                'favoriteAdded' => I18n::msg('quickbar_favorite_added'),
                'favoriteRemoved' => I18n::msg('quickbar_favorite_removed'),
                'scopeAll' => I18n::msg('quickbar_scope_all'),
                'scopeLabel' => I18n::msg('quickbar_scope_label'),
                'results' => I18n::msg('quickbar_results'),
                'clear' => I18n::msg('quickbar_clear_recent'),
            ],
        ];

        // structure tree – only with structure permissions
        $tree = '';
        if (StructureTree::allowed($user)) {
            $config['tree'] = [
                'url' => Url::backendController(TreeApi::getUrlParams()),
                'structure' => Url::backendPage('structure'),
                'languages' => array_map(
                    static fn ($l) => ['id' => $l->id, 'code' => $l->code, 'name' => $l->name],
                    StructureTree::languages($user),
                ),
            ];
            $config['i18n'] += [
                'tree' => I18n::msg('quickbar_tree'),
                'treeOpen' => I18n::msg('quickbar_tree_open'),
                'treeEmpty' => I18n::msg('quickbar_tree_empty'),
                'treeSearch' => I18n::msg('quickbar_tree_search'),
                'allDomains' => I18n::msg('quickbar_all_domains'),
                'domain' => I18n::msg('quickbar_domain'),
                'edit' => I18n::msg('quickbar_action_edit'),
                'view' => I18n::msg('quickbar_action_view'),
                'offline' => I18n::msg('quickbar_offline'),
            ];
            $tree = '<button type="button" class="qn-tree-trigger" aria-haspopup="tree" aria-expanded="false" aria-controls="qn-tree"'
                . ' title="' . escape(I18n::msg('quickbar_tree')) . '">'
                . '<i class="rex-icon fa-solid fa-sitemap" aria-hidden="true"></i>'
                . '<span class="rex-u-visually-hidden">' . escape(I18n::msg('quickbar_tree')) . '</span>'
                . '</button>';
        }

        // YForm: tables by permission, "+" for new records
        $yform = '';
        $tables = YForm\YFormTables::visible($user);
        if ($tables) {
            $config['yform'] = array_map(static fn ($table) => [
                'label' => $table->label(),
                'icon' => YForm\YFormTables::icon($table),
                'url' => YForm\YFormTables::url($table),
                'add' => YForm\YFormTables::canEdit($table, $user) ? YForm\YFormTables::url($table, ['func' => 'add']) : null,
            ], $tables);
            $config['i18n'] += [
                'yform' => I18n::msg('quickbar_yform'),
                'yformFilter' => I18n::msg('quickbar_yform_filter'),
                'yformAdd' => I18n::msg('quickbar_yform_add'),
                'yformSearch' => I18n::msg('quickbar_yform_search'),
            ];
            $yform = '<button type="button" class="qn-yform-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="qn-yform"'
                . ' title="' . escape(I18n::msg('quickbar_yform')) . '">'
                . '<i class="rex-icon fa-solid fa-table-list" aria-hidden="true"></i>'
                . '<span class="rex-u-visually-hidden">' . escape(I18n::msg('quickbar_yform')) . '</span>'
                . '</button>';
        }

        // media pool: open the pool or the upload in the core overlay, search in the palette
        $media = '';
        if (Media\MediaFinder::allowed($user)) {
            $config['media'] = [
                'pool' => Url::backendPage('mediapool/media'),
                'upload' => Url::backendPage('mediapool/upload'),
            ];
            $config['i18n'] += [
                'media' => I18n::msg('quickbar_media'),
                'mediaSearch' => I18n::msg('quickbar_media_search'),
                'mediaPool' => I18n::msg('quickbar_media_pool'),
                'mediaUpload' => I18n::msg('quickbar_media_upload'),
            ];
            $media = '<button type="button" class="qn-media-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="qn-media"'
                . ' title="' . escape(I18n::msg('quickbar_media')) . '">'
                . '<i class="rex-icon fa-solid fa-photo-film" aria-hidden="true"></i>'
                . '<span class="rex-u-visually-hidden">' . escape(I18n::msg('quickbar_media')) . '</span>'
                . '</button>';
        }

        // favorites: star button – filled if the current page is saved
        $current = Favorites::normalize('index.php?' . Request::server('QUERY_STRING', 'string', ''));
        $isFavorite = null !== $current && isset(Favorites::urls($user)[$current]);
        $config['i18n'] += [
            'favorites' => I18n::msg('quickbar_group_favorites'),
            'favoritePage' => I18n::msg('quickbar_cmd_favorite'),
            'favoritePageOn' => I18n::msg('quickbar_favorite_page_on'),
            'favoritesEmpty' => I18n::msg('quickbar_favorites_empty'),
            'favoritesAll' => I18n::msg('quickbar_favorites_all'),
            'favoritesFilter' => I18n::msg('quickbar_favorites_filter'),
        ];
        $star = '<button type="button" class="qn-fav-trigger' . ($isFavorite ? ' is-on' : '') . '" aria-haspopup="true" aria-expanded="false" aria-controls="qn-favorites"'
            . ' title="' . escape(I18n::msg('quickbar_group_favorites')) . '">'
            . '<i class="rex-icon fa-' . ($isFavorite ? 'solid' : 'regular') . ' fa-star" aria-hidden="true"></i>'
            . '<span class="rex-u-visually-hidden">' . escape(I18n::msg('quickbar_group_favorites')) . '</span>'
            . '</button>';

        // settings of this user: colour scheme, language, start page and the look (themes, font size, buttons)
        $config['settings'] = UserSettings::get($user) + ['url' => Url::backendController(UserSettingsApi::getUrlParams())];
        $config['appearance'] = Appearance::get($user) + [
            'url' => Url::backendController(AppearanceApi::getUrlParams()),
            'themes' => array_map(static fn (string $key): array => ['key' => $key, 'label' => I18n::msg('quickbar_theme_' . $key)], Appearance::THEMES),
            'min' => Appearance::SCALE_MIN, 'max' => Appearance::SCALE_MAX, 'step' => Appearance::SCALE_STEP,
        ];
        $config['i18n'] += [
            'appearance' => I18n::msg('quickbar_appearance'),
            'appearanceThemes' => I18n::msg('quickbar_appearance_themes'),
            'appearanceSize' => I18n::msg('quickbar_appearance_size'),
            'appearanceReset' => I18n::msg('quickbar_appearance_reset'),
            'appearanceNote' => I18n::msg('quickbar_appearance_note'),
            'appearanceButtons' => I18n::msg('quickbar_appearance_buttons'),
            'appearanceButtonsNote' => I18n::msg('quickbar_appearance_buttons_note'),
            'appearanceHue' => I18n::msg('quickbar_appearance_hue'),
            'appearanceTint' => I18n::msg('quickbar_appearance_tint'),
            'scheme' => I18n::msg('quickbar_settings_scheme'),
            'schemeAuto' => I18n::msg('theme_auto'),
            'schemeLight' => I18n::msg('theme_light'),
            'schemeDark' => I18n::msg('theme_dark'),
            'language' => I18n::msg('backend_language'),
            'languageDefault' => I18n::msg('user_system_default'),
            'startPage' => I18n::msg('quickbar_settings_start'),
            'startPageDefault' => I18n::msg('user_system_default'),
            'saved' => I18n::msg('quickbar_settings_saved'),
        ];
        $palette = '<button type="button" class="qn-look-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="qn-look"'
            . ' title="' . escape(I18n::msg('quickbar_appearance')) . '">'
            . '<i class="rex-icon fa-solid fa-user-gear" aria-hidden="true"></i>'
            . '<span class="rex-u-visually-hidden">' . escape(I18n::msg('quickbar_appearance')) . '</span>'
            . '</button>';

        $label = I18n::msg('quickbar_label');

        return '<div class="qn-slot"><button type="button" class="qn-trigger" aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K"'
            . ' title="' . escape($label) . '" data-quickbar="' . escape(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) . '">'
            . '<i class="rex-icon rex-icon-search" aria-hidden="true"></i>'
            . '<span class="rex-u-visually-hidden">' . escape($label) . '</span>'
            . '</button>' . $star . $tree . $media . $yform . $palette . '</div>';
    }

    /** URL of a file from assets/ with version to bust stale caches */
    private function asset(string $file): string
    {
        $path = $this->getPath('assets/' . $file);

        return $this->getAssetsUrl($file) . '?v=' . (is_file($path) ? filemtime($path) : '0');
    }
}
