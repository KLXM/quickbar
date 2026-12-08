<?php

namespace Klxm\Quickbar\Linkmap;

use Klxm\Quickbar\Query;
use Klxm\Quickbar\SearchApi;
use Klxm\Quickbar\StructureTree;
use rex;
use rex_api_function;
use rex_api_result;
use rex_article;
use rex_clang;
use rex_i18n;
use rex_request;
use rex_sql;
use rex_url;

use function array_slice;
use function implode;
use function mb_substr;
use function preg_match;
use function sprintf;
use function trim;
use function usort;

/**
 * Live search in the linkmap (read-only): index.php?rex-api-call=quickbar_linkmap&q=…&qn_language=…&opener=REX_LINK_1.
 *
 * Articles and categories by name or ID, without q the recently edited ones – by category and language permissions.
 * With opener every result carries the article ID to select.
 */
final class LinkmapApi extends rex_api_function
{
    private const LIMIT = 15;

    public function execute(): rex_api_result
    {
        $user = SearchApi::user();
        $term = trim(mb_substr(rex_request::get('q', 'string', ''), 0, 100));
        $opener = rex_request::get('opener', 'string', '');
        $opener = 1 === preg_match('/^[a-z0-9_-]+$/i', $opener) ? $opener : '';
        $languageId = rex_request::get('qn_language', 'int', 0);
        $languageId = rex_clang::exists($languageId) ? $languageId : rex_clang::getStartId();

        $items = [];
        if (StructureTree::allowed($user) && StructureTree::mayLanguage($user, $languageId)) {
            $query = new Query($term, $user, self::LIMIT);
            $sql = rex_sql::factory();
            $table = rex::getTable('article');
            $rows = $query->isEmpty()
                ? $sql->getArray('SELECT id FROM ' . $table . ' WHERE clang_id = ? ORDER BY updatedate DESC LIMIT 60', [$languageId])
                : $sql->getArray('
                    SELECT id FROM ' . $table . '
                    WHERE clang_id = ? AND (name LIKE ? OR catname LIKE ? OR id = ?)
                    LIMIT 200', [$languageId, $query->like(), $query->like(), $query->isId() ? (int) $query->words[0] : -1]);

            $found = [];
            foreach ($rows as $row) {
                $article = rex_article::get((int) $row['id'], $languageId);
                if (!$article) {
                    continue;
                }
                $categoryId = StructureTree::categoryId($article);
                if (!StructureTree::mayCategory($user, $categoryId)) {
                    continue;
                }
                $trail = StructureTree::trail($article, $languageId);
                $score = $query->isId() && (int) $query->words[0] === $article->getId() ? 10_000 : $query->score($article->getName(), implode(' ', $trail));
                if (0 === $score) {
                    continue;
                }
                $found[] = [$score, $article, $trail, $categoryId];
            }
            if (!$query->isEmpty()) {
                usort($found, static fn (array $a, array $b) => $b[0] <=> $a[0]);
            }

            foreach (array_slice($found, 0, self::LIMIT) as [, $article, $trail, $categoryId]) {
                $items[] = [
                    'title' => $article->getName(),
                    'meta' => ($trail ? implode(' › ', $trail) : rex_i18n::msg('quickbar_root')) . ' · ID ' . $article->getId()
                        . ($article->isOnline() ? '' : ' · ' . rex_i18n::msg('quickbar_offline')),
                    'icon' => 'rex-icon rex-icon-' . match (true) {
                        $article->isSiteStartArticle() => 'sitestartarticle',
                        $article->isStartArticle() => 'startarticle',
                        default => 'article',
                    },
                    // click on the row: go to the article's category in the linkmap
                    'url' => rex_url::backendPage('linkmap', ['category_id' => $categoryId, 'clang' => $languageId] + ('' !== $opener ? ['opener_input_field' => $opener] : []), false),
                    'pick' => '' !== $opener ? 'redaxo://' . $article->getId() : null,
                    'pickLabel' => sprintf('%s [%s]', $article->getName(), $article->getId()),
                ];
            }
        }

        SearchApi::json(['recent' => '' === $term, 'items' => $items]);
    }
}
