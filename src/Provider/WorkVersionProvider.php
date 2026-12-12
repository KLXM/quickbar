<?php

namespace Klxm\Quickbar\Provider;

use Klxm\Quickbar\Action;
use Klxm\Quickbar\AsQuickbarProvider;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use Override;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Content\StructurePermission;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Language\LanguagePermission;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Formatter;

use function array_map;
use function count;
use function implode;
use function strtotime;

/**
 * Pages with an unpublished work version – whose content (blocks, order, values, status) differs from the live
 * version. Only with work versions enabled (System → Settings); the core keeps this state
 * (`ArticleRevision::findChanged()`).
 */
#[AsQuickbarProvider('workversion', priority: 92, prefix: 'w')]
final class WorkVersionProvider implements Provider
{
    #[Override]
    public function label(?Query $query = null): string
    {
        return I18n::msg('quickbar_group_workversion');
    }

    #[Override]
    public function search(Query $query): iterable
    {
        if (!Core::getConfig('article_work_version', false)) {
            return [];
        }
        $user = $query->user;
        $perm = $user->getComplexPerm('structure');
        if (!$user->admin && (!$perm instanceof StructurePermission || !$perm->hasStructurePerm())) {
            return [];
        }
        $languageId = Request::get('qn_language', 'int', 0) ?: Language::getStartId();
        $languagePerm = $user->getComplexPerm('language');
        if (!$user->admin && (!$languagePerm instanceof LanguagePermission || !$languagePerm->hasPerm($languageId))) {
            return [];
        }

        $list = [];
        foreach (self::changed($languageId) as $row) {
            $article = Article::get($row['id'], $languageId);
            if (!$article) {
                continue;
            }
            $categoryId = $article->startArticle ? $article->id : $article->categoryId;
            if (!$user->admin && !$perm->hasCategoryPerm($categoryId ?: null)) {
                continue;
            }
            $trail = [];
            foreach ($article->path as $parentId) {
                if ($parentId !== $article->id && $parent = Category::get($parentId, $languageId)) {
                    $trail[] = $parent->name;
                }
            }
            $score = $query->score($article->name, implode(' ', $trail), $row['user']);
            if (0 === $score) {
                continue;
            }
            $changed = strtotime($row['changed']) ?: null;
            $list[] = new Item(
                title: $article->name,
                url: Url::backendPage('content/edit', ['article_id' => $article->id, 'category_id' => $categoryId ?? 0, 'language' => $languageId]),
                meta: implode(' · ', [
                    $trail ? implode(' › ', $trail) : I18n::msg('quickbar_root'),
                    I18n::msg('quickbar_workversion_changed', null !== $changed ? Formatter::intlDateTime($changed) : '–', $row['user'] ?: '–'),
                ]),
                icon: 'rex-icon rex-icon-unstable-version',
                badge: $row['new'] ? I18n::msg('quickbar_workversion_new') : null,
                actions: [new Action(I18n::msg('quickbar_action_view'), $article->getUrl(), 'rex-icon rex-icon-external-link', true)],
                score: $score,
            );
            if (!$query->scoped && $query->isEmpty() && count($list) >= $query->limit) {
                break;
            }
        }

        return $list;
    }

    /**
     * Pages with unpublished changes in the work version, most recently changed first – kept by the core
     * (`ArticleRevision::findChanged()`, stored state instead of comparing every page).
     *
     * @return list<array{id: int, changed: string, user: string, new: bool}>
     */
    private static function changed(int $languageId): array
    {
        $changed = ArticleRevision::findChanged($languageId);
        if ([] === $changed) {
            return [];
        }
        // new pages: nothing published yet
        $sql = Sql::factory();
        $ids = array_map(static fn (array $c): int => $c['articleId'], $changed);
        $live = [];
        foreach ($sql->getArray('SELECT DISTINCT article_id FROM rex_article_slice WHERE language_id = ? AND revision = ? AND article_id IN (' . $sql->in($ids) . ')', [$languageId, ArticleRevision::LIVE]) as $row) {
            $live[(int) $row['article_id']] = true;
        }

        return array_map(static fn (array $c): array => [
            'id' => $c['articleId'],
            'changed' => $c['date'],
            'user' => $c['user'],
            'new' => !isset($live[$c['articleId']]),
        ], $changed);
    }
}
