<?php

namespace Klxm\Quickbar\Provider;

use Klxm\Quickbar\Action;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use Klxm\Quickbar\StructureTree;
use rex;
use rex_article;
use rex_clang;
use rex_formatter;
use rex_i18n;
use rex_plugin;
use rex_request;
use rex_sql;

use function array_column;
use function array_diff;
use function array_map;
use function count;
use function implode;
use function strtotime;
use function usort;

/**
 * Pages with an unpublished working version – whose content (slices, order, values, status) differs from the live
 * version. Only with the plugin structure/version; compared via a checksum per version in a single query for all
 * pages.
 */
final class WorkVersionProvider implements Provider
{
    private const LIVE = 0;
    private const WORK = 1;

    public static function available(): bool
    {
        return rex_plugin::get('structure', 'version')->isAvailable();
    }

    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('quickbar_group_workversion');
    }

    public function search(Query $query): iterable
    {
        if (!self::available()) {
            return [];
        }
        $user = $query->user;
        if (!StructureTree::allowed($user)) {
            return [];
        }
        $languageId = rex_request::get('qn_language', 'int', 0);
        $languageId = rex_clang::exists($languageId) ? $languageId : rex_clang::getStartId();
        if (!StructureTree::mayLanguage($user, $languageId)) {
            return [];
        }

        $list = [];
        foreach (self::changed($languageId) as $row) {
            $article = rex_article::get($row['id'], $languageId);
            if (!$article) {
                continue;
            }
            $categoryId = StructureTree::categoryId($article);
            if (!StructureTree::mayCategory($user, $categoryId)) {
                continue;
            }
            $trail = StructureTree::trail($article, $languageId);
            $score = $query->score($article->getName(), implode(' ', $trail), $row['user']);
            if (0 === $score) {
                continue;
            }
            $changed = strtotime($row['changed']) ?: null;
            $list[] = new Item(
                title: $article->getName(),
                url: StructureTree::editUrl($article, $languageId),
                meta: implode(' · ', [
                    $trail ? implode(' › ', $trail) : rex_i18n::msg('quickbar_root'),
                    rex_i18n::msg('quickbar_workversion_changed', null !== $changed ? rex_formatter::intlDateTime($changed) : '–', $row['user'] ?: '–'),
                ]),
                icon: 'rex-icon rex-icon-unstable-version',
                badge: $row['new'] ? rex_i18n::msg('quickbar_workversion_new') : null,
                actions: [new Action(rex_i18n::msg('quickbar_action_view'), $article->getUrl(), 'rex-icon rex-icon-external-link', true)],
                score: $score,
            );
            if (!$query->scoped && $query->isEmpty() && count($list) >= $query->limit) {
                break;
            }
        }

        return $list;
    }

    /**
     * Pages whose working version differs from the live version, most recently changed first.
     *
     * @return list<array{id: int, changed: string, user: string, new: bool}>
     */
    private static function changed(int $languageId): array
    {
        $sql = rex_sql::factory();
        $table = rex::getTable('article_slice');
        // all content columns (value1…20, media…, link…, module, position, status – whatever this REDAXO has)
        $columns = array_diff(
            array_column(rex_sql::showColumns($table), 'name'),
            ['id', 'article_id', 'clang_id', 'revision', 'createdate', 'createuser', 'updatedate', 'updateuser'],
        );
        $columns = implode(', ', array_map(static fn (string $c) => 'IFNULL(' . $sql->escapeIdentifier($c) . ', "")', $columns));

        // checksum over the entire content of a version
        $sql->setQuery('SET SESSION group_concat_max_len = 16777216');
        $rows = $sql->getArray('
            SELECT article_id, revision,
                MD5(GROUP_CONCAT(CONCAT_WS("|", ' . $columns . ') ORDER BY ctype_id, priority SEPARATOR "#")) AS sig,
                MAX(updatedate) AS changed,
                SUBSTRING_INDEX(GROUP_CONCAT(updateuser ORDER BY updatedate DESC), ",", 1) AS user
            FROM ' . $table . ' WHERE clang_id = ? AND revision IN (?, ?)
            GROUP BY article_id, revision', [$languageId, self::LIVE, self::WORK]);

        $by = [];
        foreach ($rows as $row) {
            $by[(int) $row['article_id']][(int) $row['revision']] = $row;
        }
        $list = [];
        foreach ($by as $id => $revisions) {
            $work = $revisions[self::WORK] ?? null;
            $live = $revisions[self::LIVE] ?? null;
            if (null === $work || (null !== $live && $live['sig'] === $work['sig'])) {
                continue;
            }
            $list[] = ['id' => $id, 'changed' => (string) $work['changed'], 'user' => (string) $work['user'], 'new' => null === $live];
        }
        usort($list, static fn (array $a, array $b) => $b['changed'] <=> $a['changed']);

        return $list;
    }
}
