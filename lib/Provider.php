<?php

namespace Klxm\Quickbar;

/**
 * Source of results in the command palette – one group in the result list.
 *
 * Registered in the boot.php of an addon, via the extension point QUICKBAR_PROVIDERS:
 *
 *     rex_extension::register('QUICKBAR_PROVIDERS', static function (): void {
 *         Quickbar::register('news', new NewsProvider(), priority: 40, prefix: 'n');
 *     });
 *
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
 *             foreach (rex_sql::factory()->getArray('SELECT id, title FROM rex_news WHERE title LIKE ? LIMIT 30', [$query->like()]) as $row) {
 *                 yield new Item($row['title'], rex_url::backendPage('news', ['id' => $row['id']], false), icon: 'rex-icon fa-newspaper');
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
