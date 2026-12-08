<?php

namespace Klxm\Quickbar;

use Klxm\Quickbar\Command\CommandProvider;
use Klxm\Quickbar\Linkmap\LinkmapApi;
use Klxm\Quickbar\Linkmap\LinkmapExtension;
use Klxm\Quickbar\Media\MediaApi;
use Klxm\Quickbar\Media\MediaPoolExtension;
use Klxm\Quickbar\Provider\FavoriteProvider;
use Klxm\Quickbar\Provider\MediaProvider;
use Klxm\Quickbar\Provider\PageProvider;
use Klxm\Quickbar\Provider\StructureProvider;
use Klxm\Quickbar\Provider\UserProvider;
use Klxm\Quickbar\Provider\WorkVersionProvider;
use Klxm\Quickbar\Snippets\SnippetsProvider;
use Klxm\Quickbar\YForm\YFormProvider;
use Klxm\Quickbar\YForm\YFormTables;
use rex;
use rex_addon;
use rex_api_function;
use rex_backend_login;
use rex_be_controller;
use rex_extension;
use rex_extension_point;
use rex_i18n;
use rex_request;
use rex_url;
use rex_user;
use rex_view;

use function array_map;
use function array_merge;
use function is_array;
use function json_encode;
use function rex_escape;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/**
 * Quickbar: backend command palette – buttons in the top bar (meta navigation), ⌘K/Ctrl+K everywhere.
 *
 * Sources: {@see Provider}, registered via {@see Quickbar::register()}.
 */
final class QuickbarAddon
{
    public const PERM = 'quickbar[]';

    public static function addon(): rex_addon
    {
        return rex_addon::get('quickbar');
    }

    /** May the user use Quickbar? Admins always, others with the permission quickbar[] */
    public static function allowed(?rex_user $user): bool
    {
        return null !== $user && ($user->isAdmin() || $user->hasPerm(self::PERM));
    }

    public static function boot(): void
    {
        if (!rex::isBackend() || !rex_backend_login::hasSession() || '2factor_auth_verify' === rex_be_controller::getCurrentPage()) {
            return;
        }
        $user = rex::getUser();
        if (!self::allowed($user)) {
            return;
        }

        rex_api_function::register('quickbar', SearchApi::class);
        rex_api_function::register('quickbar_favorite', FavoriteApi::class);
        rex_api_function::register('quickbar_tree', TreeApi::class);
        rex_api_function::register('quickbar_media', MediaApi::class);
        rex_api_function::register('quickbar_linkmap', LinkmapApi::class);

        self::registerProviders();

        $addon = self::addon();
        rex_view::addCssFile($addon->getAssetsUrl('quickbar.css'));
        rex_view::addJsFile($addon->getAssetsUrl('quickbar.js'), [rex_view::JS_DEFERED => true]);
        rex_view::addJsFile($addon->getAssetsUrl('media-search.js'), [rex_view::JS_DEFERED => true]);

        MediaPoolExtension::boot();
        LinkmapExtension::boot();

        // buttons in front of the meta navigation (user name, logout)
        rex_extension::register('META_NAVI', static function (rex_extension_point $ep): array {
            $items = $ep->getSubject();
            $items = is_array($items) ? $items : [];
            $user = rex::getUser();
            if (null === $user) {
                return $items;
            }

            return array_merge(['<li class="qn-meta">' . self::slot($user) . '</li>'], $items);
        });
    }

    /** The built-in sources; other addons add theirs via QUICKBAR_PROVIDERS */
    public static function registerProviders(): void
    {
        Quickbar::register('favorites', FavoriteProvider::class, 110, 'f', 12);
        Quickbar::register('pages', PageProvider::class, 100, 'p');
        Quickbar::register('commands', CommandProvider::class, 95, '>');
        if (WorkVersionProvider::available()) {
            Quickbar::register('workversion', WorkVersionProvider::class, 92, 'w');
        }
        Quickbar::register('structure', StructureProvider::class, 90, 'a');
        Quickbar::register('media', MediaProvider::class, 80, 'm');
        if (SnippetsProvider::available()) {
            Quickbar::register('snippets', SnippetsProvider::class, 70, 's');
        }
        if (YFormTables::available()) {
            Quickbar::register('yform', YFormProvider::class, 60, 'y');
        }
        Quickbar::register('users', UserProvider::class, 50, 'u');
    }

    /**
     * Imports the favorites of quick_navigation (REDAXO 5) once – only if Quickbar has none yet.
     *
     * quick_navigation stores per user category IDs (quick_navigation_favs<id>) and backend pages
     * (quick_navigation_addon_favs<id>). Categories become favorites of the structure page, pages links to them.
     *
     * @return int number of imported favorites
     */
    public static function importQuickNavigation(): int
    {
        return Favorites::importQuickNavigation();
    }

    /** Buttons in the top bar; the script builds the palette when first opened */
    private static function slot(rex_user $user): string
    {
        $config = [
            'url' => rex_url::backendController(SearchApi::getUrlParams(), false),
            'favoriteUrl' => rex_url::backendController(FavoriteApi::getUrlParams(), false),
            'storage' => 'quickbar:' . (string) rex::getProperty('instname', rex::getServerName()) . ':' . $user->getId(),
            'prefixes' => Quickbar::prefixes(),
            'i18n' => [
                'label' => rex_i18n::msg('quickbar_label'),
                'placeholder' => rex_i18n::msg('quickbar_placeholder'),
                'recent' => rex_i18n::msg('quickbar_recent'),
                'empty' => rex_i18n::msg('quickbar_empty'),
                'loading' => rex_i18n::msg('quickbar_loading'),
                'error' => rex_i18n::msg('quickbar_error'),
                'open' => rex_i18n::msg('quickbar_hint_open'),
                'newTab' => rex_i18n::msg('quickbar_hint_new_tab'),
                'actions' => rex_i18n::msg('quickbar_hint_actions'),
                'close' => rex_i18n::msg('quickbar_hint_close'),
                'favorite' => rex_i18n::msg('quickbar_hint_favorite'),
                'favoriteAdd' => rex_i18n::msg('quickbar_favorite_add'),
                'favoriteRemove' => rex_i18n::msg('quickbar_favorite_remove'),
                'favoriteAdded' => rex_i18n::msg('quickbar_favorite_added'),
                'favoriteRemoved' => rex_i18n::msg('quickbar_favorite_removed'),
                'scopeAll' => rex_i18n::msg('quickbar_scope_all'),
                'scopeLabel' => rex_i18n::msg('quickbar_scope_label'),
                'results' => rex_i18n::msg('quickbar_results'),
                'clear' => rex_i18n::msg('quickbar_clear_recent'),
            ],
        ];

        // structure tree – only with structure permissions
        $tree = '';
        if (StructureTree::allowed($user)) {
            $config['tree'] = [
                'url' => rex_url::backendController(TreeApi::getUrlParams(), false),
                'structure' => rex_url::backendPage('structure', [], false),
                'languages' => array_map(
                    static fn ($l) => ['id' => $l->getId(), 'code' => $l->getCode(), 'name' => $l->getName()],
                    StructureTree::languages($user),
                ),
            ];
            $config['i18n'] += [
                'tree' => rex_i18n::msg('quickbar_tree'),
                'treeOpen' => rex_i18n::msg('quickbar_tree_open'),
                'treeEmpty' => rex_i18n::msg('quickbar_tree_empty'),
                'treeSearch' => rex_i18n::msg('quickbar_tree_search'),
                'allDomains' => rex_i18n::msg('quickbar_all_domains'),
                'domain' => rex_i18n::msg('quickbar_domain'),
                'edit' => rex_i18n::msg('quickbar_action_edit'),
                'view' => rex_i18n::msg('quickbar_action_view'),
                'offline' => rex_i18n::msg('quickbar_offline'),
            ];
            $tree = self::button('qn-tree-trigger', 'tree', 'qn-tree', 'quickbar_tree', 'fa-solid fa-sitemap');
        }

        // YForm: tables by permission, "+" for new records
        $yform = '';
        $tables = YFormTables::visible($user);
        if ($tables) {
            $config['yform'] = array_map(static fn ($table) => [
                'label' => YFormTables::label($table),
                'icon' => YFormTables::icon($table),
                'url' => YFormTables::url($table),
                'add' => YFormTables::canEdit($table, $user) ? YFormTables::url($table, ['func' => 'add']) : null,
            ], $tables);
            $config['i18n'] += [
                'yform' => rex_i18n::msg('quickbar_yform'),
                'yformFilter' => rex_i18n::msg('quickbar_yform_filter'),
                'yformAdd' => rex_i18n::msg('quickbar_yform_add'),
                'yformSearch' => rex_i18n::msg('quickbar_yform_search'),
            ];
            $yform = self::button('qn-yform-trigger', 'true', 'qn-yform', 'quickbar_yform', 'fa-solid fa-table-list');
        }

        // favorites: star button – filled if the current page is saved
        $current = Favorites::normalize('index.php?' . rex_request::server('QUERY_STRING', 'string', ''));
        $isFavorite = null !== $current && isset(Favorites::urls($user)[$current]);
        $config['i18n'] += [
            'favorites' => rex_i18n::msg('quickbar_group_favorites'),
            'favoritePage' => rex_i18n::msg('quickbar_cmd_favorite'),
            'favoritePageOn' => rex_i18n::msg('quickbar_favorite_page_on'),
            'favoritesEmpty' => rex_i18n::msg('quickbar_favorites_empty'),
            'favoritesAll' => rex_i18n::msg('quickbar_favorites_all'),
            'favoritesFilter' => rex_i18n::msg('quickbar_favorites_filter'),
        ];
        $star = self::button('qn-fav-trigger' . ($isFavorite ? ' is-on' : ''), 'true', 'qn-favorites', 'quickbar_group_favorites', 'fa-' . ($isFavorite ? 'solid' : 'regular') . ' fa-star');

        $label = rex_i18n::msg('quickbar_label');

        return '<div class="qn-slot"><button type="button" class="qn-trigger" aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K"'
            . ' title="' . rex_escape($label) . '" data-quickbar="' . rex_escape(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) . '">'
            . '<i class="rex-icon rex-icon-search" aria-hidden="true"></i>'
            . '<span class="sr-only">' . rex_escape($label) . '</span>'
            . '</button>' . $star . $tree . $yform . '</div>';
    }

    private static function button(string $class, string $popup, string $controls, string $label, string $icon): string
    {
        $label = rex_i18n::msg($label);

        return '<button type="button" class="' . $class . '" aria-haspopup="' . $popup . '" aria-expanded="false" aria-controls="' . $controls . '"'
            . ' title="' . rex_escape($label) . '">'
            . '<i class="rex-icon ' . $icon . '" aria-hidden="true"></i>'
            . '<span class="sr-only">' . rex_escape($label) . '</span>'
            . '</button>';
    }
}
