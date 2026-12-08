<?php

namespace Klxm\Quickbar\Provider;

use Klxm\Quickbar\Action;
use Klxm\Quickbar\Domain\Domains;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use Klxm\Quickbar\StructureTree;
use rex;
use rex_article;
use rex_category;
use rex_clang;
use rex_i18n;
use rex_request;
use rex_sql;
use rex_url;

use function array_fill;
use function array_filter;
use function array_map;
use function array_values;
use function count;
use function implode;
use function in_array;

/** Articles and categories – by name or ID, without input the recently edited ones */
final class StructureProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return rex_i18n::msg($query?->isEmpty() ? 'quickbar_recent_edits' : 'quickbar_group_structure');
    }

    public function search(Query $query): iterable
    {
        $user = $query->user;
        if (!StructureTree::allowed($user)) {
            return [];
        }
        $languages = array_map(static fn (rex_clang $l) => $l->getId(), StructureTree::languages($user));
        if (!$languages) {
            return [];
        }
        // language of the page the palette was opened on, otherwise the first allowed one
        $preferred = rex_request::get('qn_language', 'int', 0);
        $preferred = in_array($preferred, $languages, true) ? $preferred : $languages[0];

        $sql = rex_sql::factory();
        $table = rex::getTable('article');
        $in = implode(',', array_fill(0, count($languages), '?'));
        if ($query->isEmpty()) {
            // recently edited – only in the preferred language
            $rows = $sql->getArray('SELECT id, clang_id FROM ' . $table . ' WHERE clang_id = ? ORDER BY updatedate DESC LIMIT 40', [$preferred]);
        } elseif ($query->isId()) {
            $rows = $sql->getArray('SELECT id, clang_id FROM ' . $table . ' WHERE id = ? AND clang_id IN (' . $in . ')', [(int) $query->words[0], ...$languages]);
        } else {
            $rows = $sql->getArray('
                SELECT id, clang_id FROM ' . $table . '
                WHERE (name LIKE ? OR catname LIKE ?) AND clang_id IN (' . $in . ')
                ORDER BY updatedate DESC LIMIT 200', [$query->like(), $query->like(), ...$languages]);
        }

        // one result per article: preferred language, otherwise the first one that matches
        $items = [];
        $multi = count($languages) > 1;
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $languageId = (int) $row['clang_id'];
            if (isset($items[$id]) && $languageId !== $preferred) {
                continue;
            }
            $item = $this->item($id, $languageId, $query, $multi && $languageId !== $preferred);
            if (null !== $item) {
                $items[$id] = $item;
            }
            if ($query->isEmpty() && count($items) >= $query->limit) {
                break;
            }
        }

        return array_values($items);
    }

    private function item(int $id, int $languageId, Query $query, bool $showLanguage): ?Item
    {
        $article = rex_article::get($id, $languageId);
        if (!$article instanceof rex_article) {
            return null;
        }
        $categoryId = StructureTree::categoryId($article);
        if (!StructureTree::mayCategory($query->user, $categoryId)) {
            return null;
        }
        $category = $article->isStartArticle() ? rex_category::get($article->getId(), $languageId) : null;
        $title = $category?->getName() ?: $article->getName();

        $trail = StructureTree::trail($article, $languageId);
        $score = $query->isId() ? 1000 : $query->score($title, $article->getName(), implode(' ', $trail));
        if (0 === $score) {
            return null;
        }

        $actions = [
            new Action(
                rex_i18n::msg('quickbar_action_structure'),
                rex_url::backendPage('structure', ['category_id' => $categoryId, 'clang' => $languageId], false),
                'rex-icon rex-icon-open-category',
            ),
            new Action(rex_i18n::msg('quickbar_action_view'), $article->getUrl(), 'rex-icon rex-icon-external-link', true),
        ];

        $badges = [];
        if (Domains::multiple()) {
            $badges[] = Domains::forPath([...$article->getPathAsArray(), $article->getId()])?->label;
        }
        if ($showLanguage) {
            $badges[] = rex_clang::get($languageId)?->getCode();
        }
        if (!$article->isOnline()) {
            $badges[] = rex_i18n::msg('quickbar_offline');
        }
        $badges = array_filter($badges);

        return new Item(
            title: $title,
            url: StructureTree::editUrl($article, $languageId),
            meta: ($trail ? implode(' › ', $trail) : rex_i18n::msg('quickbar_root')) . ' · ID ' . $article->getId(),
            icon: match (true) {
                $article->isSiteStartArticle() => 'rex-icon rex-icon-sitestartarticle',
                null !== $category => 'rex-icon rex-icon-category',
                default => 'rex-icon rex-icon-article',
            },
            badge: $badges ? implode(' · ', $badges) : null,
            actions: $actions,
            score: $score,
        );
    }
}
