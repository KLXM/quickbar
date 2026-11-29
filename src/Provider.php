<?php

namespace Klxm\Quickbar;

/**
 * Source of results in the command palette – one group in the result list.
 *
 * Registered via attribute; the class needs a constructor without required arguments:
 *
 *     #[AsQuickbarProvider('news', priority: 40, prefix: 'n')]
 *     final class NewsProvider implements Provider
 *     {
 *         public function label(?Query $query = null): string
 *         {
 *             return 'News';
 *         }
 *
 *         public function search(Query $query): iterable
 *         {
 *             if ($query->isEmpty() || !$query->user->hasPerm('news[]')) {
 *                 return;
 *             }
 *             foreach (News::query()->where('title', $query->like(), 'LIKE')->limit($query->limit) as $news) {
 *                 yield new Item($news->title, Url::backendPage('news', ['id' => $news->id]), icon: 'rex-icon fa-newspaper');
 *             }
 *         }
 *     }
 *
 * The source is responsible for permissions: it may only return what the user ($query->user) is allowed to open.
 */
interface Provider
{
    /** Group heading – without $query for the list of prefixes, with $query e.g. "Recently edited" for empty input */
    public function label(?Query $query = null): string;

    /**
     * Results for the input – at most $query->limit; for empty input ($query->isEmpty()) suggestions such as
     * "recently edited" or nothing.
     *
     * @return iterable<Item>
     */
    public function search(Query $query): iterable;
}
