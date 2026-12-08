<?php

namespace Klxm\Quickbar\Command;

use Klxm\Quickbar\Item;
use Klxm\Quickbar\Media\MediaFinder;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use Klxm\Quickbar\StructureTree;
use Klxm\Quickbar\YForm\YFormTables;
use rex_category;
use rex_clang;
use rex_csrf_token;
use rex_extension;
use rex_extension_point;
use rex_i18n;
use rex_request;
use rex_url;

use function is_array;

/**
 * Commands: create new items and admin tasks – all with ">", otherwise only matching ones in the regular search.
 *
 * More commands via the extension point QUICKBAR_COMMANDS (subject: list of {@see Item}, param "query": {@see Query}):
 *
 *     rex_extension::register('QUICKBAR_COMMANDS', static function (rex_extension_point $ep): array {
 *         $commands = $ep->getSubject();
 *         if ($ep->getParam('query')->user->isAdmin()) {
 *             $commands[] = new Item('Sitemap neu erzeugen', rex_url::backendPage('seo/sitemap', ['func' => 'generate'], false), icon: 'rex-icon fa-sitemap');
 *         }
 *         return $commands;
 *     });
 */
final class CommandProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('quickbar_group_commands');
    }

    public function search(Query $query): iterable
    {
        if ($query->isEmpty() && !$query->scoped) {
            return [];
        }
        $commands = rex_extension::registerPoint(new rex_extension_point('QUICKBAR_COMMANDS', $this->commands($query), ['query' => $query]));

        $list = [];
        foreach (is_array($commands) ? $commands : [] as $item) {
            if (!$item instanceof Item) {
                continue;
            }
            $score = $query->score($item->title, (string) $item->meta);
            if ($score > 0) {
                $item->score = $score;
                $list[] = $item;
            }
        }

        return $list;
    }

    /** @return list<Item> */
    private function commands(Query $query): array
    {
        $user = $query->user;
        $msg = rex_i18n::msg(...);

        // save the page the palette was opened on as a favorite (handled by the script)
        $list = [new Item($msg('quickbar_cmd_favorite'), '#qn-favorite-page', $msg('quickbar_group_favorites'), 'rex-icon fa-solid fa-star')];

        // structure: in the current category (otherwise top level)
        $languageId = rex_request::get('qn_language', 'int', 0);
        $languageId = rex_clang::exists($languageId) ? $languageId : rex_clang::getStartId();
        $categoryId = rex_request::get('qn_category', 'int', 0);
        $category = $categoryId > 0 ? rex_category::get($categoryId, $languageId) : null;
        $categoryId = null !== $category ? $category->getId() : 0;
        $where = $category ? '»' . $category->getName() . '«' : $msg('quickbar_root');
        $mayHere = StructureTree::mayCategory($user, $categoryId) && StructureTree::mayLanguage($user, $languageId);
        if ($mayHere && $user->hasPerm('addArticle[]')) {
            $list[] = new Item($msg('quickbar_cmd_article', $where), rex_url::backendPage('structure', ['category_id' => $categoryId, 'clang' => $languageId, 'function' => 'add_art'], false), $msg('quickbar_cmd_new'), 'rex-icon rex-icon-add-article');
        }
        if ($mayHere && $user->hasPerm('addCategory[]')) {
            $list[] = new Item($msg('quickbar_cmd_category', $where), rex_url::backendPage('structure', ['category_id' => $categoryId, 'clang' => $languageId, 'function' => 'add_cat'], false), $msg('quickbar_cmd_new'), 'rex-icon rex-icon-add-category');
        }

        // media pool (opens in its window)
        if (MediaFinder::allowed($user)) {
            $list[] = new Item($msg('quickbar_cmd_upload'), rex_url::backendPage('mediapool/upload', [], false), $msg('quickbar_group_media'), 'rex-icon rex-icon-add-media', popup: true);
        }

        // YForm: new record per table with edit permission, the table fields for admins
        foreach (YFormTables::visible($user) as $table) {
            if (YFormTables::canEdit($table, $user)) {
                $list[] = new Item($msg('quickbar_cmd_record', YFormTables::label($table)), YFormTables::url($table, ['func' => 'add']), $msg('quickbar_group_yform'), YFormTables::icon($table));
            }
            if ($user->isAdmin()) {
                $list[] = new Item($msg('quickbar_cmd_designer', YFormTables::label($table)), rex_url::backendPage('yform/manager/table_field', ['table_name' => $table->getTableName()], false), 'YForm', 'rex-icon fa-th-large');
            }
        }

        // admins
        if ($user->isAdmin()) {
            $list[] = new Item($msg('quickbar_cmd_user'), rex_url::backendPage('users/users', ['FUNC_ADD' => 1], false), $msg('quickbar_group_users'), 'rex-icon rex-icon-add-user');
            $list[] = new Item($msg('quickbar_cmd_cache'), rex_url::backendPage('system/settings', ['func' => 'generate'] + rex_csrf_token::factory('system')->getUrlParams(), false), $msg('quickbar_cmd_cache_meta'), 'rex-icon rex-icon-delete');
        }

        return $list;
    }
}
