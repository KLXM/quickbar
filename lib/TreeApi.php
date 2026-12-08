<?php

namespace Klxm\Quickbar;

use Klxm\Quickbar\Domain\Domain;
use Klxm\Quickbar\Domain\Domains;
use rex_api_function;
use rex_api_result;
use rex_article;
use rex_category;
use rex_request;

use function array_map;
use function array_values;
use function in_array;
use function mb_substr;
use function trim;

/**
 * Structure tree (read-only): index.php?rex-api-call=quickbar_tree&category_id=…&qn_language=….
 *
 *  - category_id  level to load (0 = top)
 *  - q            search: only matches and their categories, expanded
 *  - domain       domain key (* = all; omitted: the domain of the page from open)
 *  - open         article or category ID up to which the tree is returned expanded (only with category_id=0)
 */
final class TreeApi extends rex_api_function
{
    public function execute(): rex_api_result
    {
        $user = SearchApi::user();
        $languages = StructureTree::languages($user);
        $ids = array_map(static fn ($l) => $l->getId(), $languages);
        $languageId = rex_request::get('qn_language', 'int', 0);
        $languageId = in_array($languageId, $ids, true) ? $languageId : ($ids[0] ?? 0);

        $result = ['items' => [], 'open' => null, 'domains' => [], 'domain' => null];
        if (StructureTree::allowed($user) && $ids) {
            $categoryId = rex_request::get('category_id', 'int', 0);
            $openId = rex_request::get('open', 'int', 0);

            // domains: the selected one, otherwise that of the current page; "*" = all
            $domain = null;
            if (Domains::multiple()) {
                $result['domains'] = array_values(array_map(static fn (Domain $d) => $d->toArray(), Domains::all()));
                $key = rex_request::get('domain', 'string', '');
                if ('*' !== $key) {
                    $domain = Domains::get($key);
                    if (!$domain && $openId > 0 && $article = rex_article::get($openId, $languageId)) {
                        $domain = Domains::forPath([...$article->getPathAsArray(), $article->getId()]);
                    }
                }
                $result['domain'] = null !== $domain ? $domain->key : '*';
            }
            $tree = new StructureTree($user, $languageId, $domain);

            // expand to the current position: path of the category (or of the article's category)
            $open = [];
            if (0 === $categoryId && $openId > 0) {
                $article = rex_article::get($openId, $languageId);
                $category = $article ? rex_category::get(StructureTree::categoryId($article), $languageId) : null;
                if ($category) {
                    $open = [...$category->getPathAsArray(), $category->getId()];
                }
                $result['open'] = $openId;
            }
            $term = mb_substr(rex_request::get('q', 'string', ''), 0, 100);
            if ('' !== trim($term)) {
                $result = [...$result, ...$tree->search($term)];
            } else {
                $result['items'] = $tree->level($categoryId, $open);
            }
        }
        $result['language'] = $languageId;

        SearchApi::json($result);
    }
}
