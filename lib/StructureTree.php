<?php

namespace Klxm\Quickbar;

use Klxm\Quickbar\Domain\Domain;
use Klxm\Quickbar\Domain\Domains;
use rex_article;
use rex_category;
use rex_clang;
use rex_clang_perm;
use rex_sql;
use rex_structure_perm;
use rex_url;
use rex_user;

use function addcslashes;
use function array_filter;
use function array_map;
use function array_values;
use function ctype_digit;
use function in_array;
use function trim;

/**
 * Structure tree for the button next to the search: categories and articles of one level, by user permissions.
 *
 * Users without access to the whole structure see their mount points at the top level.
 */
final class StructureTree
{
    private readonly ?rex_structure_perm $perm;

    /** @var list<int> root categories of other domains (hidden) */
    private readonly array $exclude;

    public function __construct(
        private readonly rex_user $user,
        private readonly int $languageId,
        /** only this domain (null = whole structure) */
        private readonly ?Domain $domain = null,
    ) {
        $perm = $user->getComplexPerm('structure');
        $this->perm = $perm instanceof rex_structure_perm ? $perm : null;
        $this->exclude = $domain ? Domains::otherMounts($domain) : [];
    }

    public static function allowed(rex_user $user): bool
    {
        $perm = $user->getComplexPerm('structure');

        return $user->isAdmin() || ($perm instanceof rex_structure_perm && $perm->hasStructurePerm());
    }

    /**
     * Languages the user may edit.
     *
     * @return list<rex_clang>
     */
    public static function languages(rex_user $user): array
    {
        $perm = $user->getComplexPerm('clang');

        return array_values(array_filter(
            rex_clang::getAll(),
            static fn (rex_clang $l) => $user->isAdmin() || ($perm instanceof rex_clang_perm && $perm->hasPerm($l->getId())),
        ));
    }

    /** May the user open this category (0 / null = top level)? */
    public static function mayCategory(rex_user $user, ?int $categoryId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        $perm = $user->getComplexPerm('structure');
        if (!$perm instanceof rex_structure_perm) {
            return false;
        }
        // top level only with access to the whole structure
        return $categoryId ? $perm->hasCategoryPerm($categoryId) : $perm->hasAll();
    }

    /** May the user edit this language? */
    public static function mayLanguage(rex_user $user, int $languageId): bool
    {
        $perm = $user->getComplexPerm('clang');

        return $user->isAdmin() || ($perm instanceof rex_clang_perm && $perm->hasPerm($languageId));
    }

    /**
     * Names of the categories above an article ("About us › Team").
     *
     * @return list<string>
     */
    public static function trail(rex_article $article, int $languageId): array
    {
        $trail = [];
        foreach ($article->getPathAsArray() as $parentId) {
            if ($parentId !== $article->getId() && $parent = rex_category::get($parentId, $languageId)) {
                $trail[] = $parent->getName();
            }
        }

        return $trail;
    }

    /** Category of an article: itself for start articles (categories), otherwise its category (0 = top level) */
    public static function categoryId(rex_article $article): int
    {
        return $article->isStartArticle() ? $article->getId() : $article->getCategoryId();
    }

    /** Backend URL to edit the content of an article */
    public static function editUrl(rex_article $article, int $languageId): string
    {
        return rex_url::backendPage('content/edit', [
            'article_id' => $article->getId(),
            'category_id' => self::categoryId($article),
            'clang' => $languageId,
            'mode' => 'edit',
        ], false);
    }

    /**
     * Nodes of one level (0 = top); along $open (category IDs) including their children.
     *
     * With $filter only the nodes in $filter['show'] – categories in $filter['open'] expanded, nodes in
     * $filter['match'] highlighted (search, {@see search()}).
     *
     * @param list<int> $open
     * @param array{show: array<int, true>, open: array<int, true>, match: array<int, true>}|null $filter
     * @return list<array<string, mixed>>
     */
    public function level(int $categoryId, array $open = [], ?array $filter = null): array
    {
        if (0 === $categoryId && $this->domain && 0 !== $this->domain->mountId) {
            // domain with its own root category: its content is the top level
            [$categories, $articles] = $this->domainRoot($this->domain->mountId);
        } elseif (0 === $categoryId) {
            $categories = $this->rootCategories();
            $articles = $this->all() ? rex_article::getRootArticles(false, $this->languageId) : [];
        } else {
            $category = rex_category::get($categoryId, $this->languageId);
            if (!$category || !$this->may($category->getId())) {
                return [];
            }
            $categories = $category->getChildren(false);
            $articles = $category->getArticles(false);
        }

        $nodes = [];
        foreach ($categories as $category) {
            $id = $category->getId();
            if (in_array($id, $this->exclude, true)) {
                continue;
            }
            if (null !== $filter && !isset($filter['show'][$id])) {
                continue;
            }
            $node = $this->category($category);
            if (null !== $filter) {
                $node['match'] = isset($filter['match'][$id]);
                if (isset($filter['open'][$id])) {
                    $node['items'] = $this->level($id, [], $filter);
                    $node['expanded'] = true;
                }
            } elseif (in_array($id, $open, true) && $node['children']) {
                $node['items'] = $this->level($id, $open);
                $node['expanded'] = true;
            }
            $nodes[] = $node;
        }
        foreach ($articles as $article) {
            if ($article->isStartArticle() || (null !== $filter && !isset($filter['show'][$article->getId()]))) {
                continue;
            }
            $node = $this->article($article);
            $node['match'] = null !== $filter;
            $nodes[] = $node;
        }

        return $nodes;
    }

    /**
     * Tree with only the matches for $term (name or ID) and their parent categories, expanded.
     *
     * @return array{items: list<array<string, mixed>>, count: int}
     */
    public function search(string $term, int $limit = 150): array
    {
        $term = trim($term);
        if ('' === $term) {
            return ['items' => [], 'count' => 0];
        }
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $rows = rex_sql::factory()->getArray('
            SELECT id FROM ' . \rex::getTable('article') . '
            WHERE clang_id = ? AND (name LIKE ? OR catname LIKE ? OR id = ?)
            ORDER BY priority LIMIT ' . $limit, [$this->languageId, $like, $like, ctype_digit($term) ? (int) $term : -1]);

        $filter = ['show' => [], 'open' => [], 'match' => []];
        $count = 0;
        foreach ($rows as $row) {
            $article = rex_article::get((int) $row['id'], $this->languageId);
            if (!$article) {
                continue;
            }
            $categoryId = self::categoryId($article);
            if ($categoryId && !$this->may($categoryId)) {
                continue;
            }
            if (!$this->inDomain($article)) {
                continue;
            }
            if (!$categoryId && !$this->all()) {
                continue;
            }
            ++$count;
            $filter['show'][$article->getId()] = true;
            $filter['match'][$article->getId()] = true;
            foreach ($article->getPathAsArray() as $parentId) {
                if ($parentId !== $article->getId()) {
                    $filter['show'][$parentId] = true;
                    $filter['open'][$parentId] = true;
                }
            }
        }

        return ['items' => $count ? $this->level(0, [], $filter) : [], 'count' => $count];
    }

    /**
     * Content of a domain's root category – users without access see their mount points inside it.
     *
     * @return array{list<rex_category>, list<rex_article>}
     */
    private function domainRoot(int $mountId): array
    {
        $mount = rex_category::get($mountId, $this->languageId);
        if (!$mount) {
            return [[], []];
        }
        if ($this->may($mountId)) {
            return [$mount->getChildren(false), $mount->getArticles(false)];
        }

        return [array_values(array_filter(
            $this->rootCategories(),
            static fn (rex_category $c) => in_array($mountId, $c->getPathAsArray(), true),
        )), []];
    }

    /** Does the page belong to the selected domain? */
    private function inDomain(rex_article $article): bool
    {
        if (!$this->domain) {
            return true;
        }
        $path = [...$article->getPathAsArray(), $article->getId()];
        if (0 !== $this->domain->mountId && !in_array($this->domain->mountId, $path, true)) {
            return false;
        }
        foreach ($this->exclude as $mount) {
            if (in_array($mount, $path, true)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<rex_category> */
    private function rootCategories(): array
    {
        if ($this->all()) {
            return rex_category::getRootCategories(false, $this->languageId);
        }

        // mount points in the selected language
        return array_values(array_filter(array_map(
            fn (rex_category $c) => rex_category::get($c->getId(), $this->languageId),
            null !== $this->perm ? $this->perm->getMountpointCategories() : [],
        )));
    }

    /** @return array<string, mixed> */
    private function category(rex_category $category): array
    {
        $start = rex_article::get($category->getId(), $this->languageId);

        return [
            'id' => $category->getId(),
            'type' => 'category',
            'name' => $category->getName(),
            'online' => $category->isOnline(),
            'children' => [] !== $category->getChildren(false) || [] !== array_filter($category->getArticles(false), static fn (rex_article $a) => !$a->isStartArticle()),
            'url' => rex_url::backendPage('structure', ['category_id' => $category->getId(), 'clang' => $this->languageId], false),
            'edit' => $start ? self::editUrl($start, $this->languageId) : null,
            'view' => $start?->getUrl(),
        ];
    }

    /** @return array<string, mixed> */
    private function article(rex_article $article): array
    {
        return [
            'id' => $article->getId(),
            'type' => $article->isSiteStartArticle() ? 'home' : 'article',
            'name' => $article->getName(),
            'online' => $article->isOnline(),
            'children' => false,
            'url' => self::editUrl($article, $this->languageId),
            'edit' => null,
            'view' => $article->getUrl(),
        ];
    }

    private function all(): bool
    {
        return $this->user->isAdmin() || (null !== $this->perm && $this->perm->hasAll());
    }

    private function may(int $categoryId): bool
    {
        return $this->user->isAdmin() || (null !== $this->perm && $this->perm->hasCategoryPerm($categoryId));
    }
}
