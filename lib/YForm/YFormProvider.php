<?php

namespace Klxm\Quickbar\YForm;

use Klxm\Quickbar\Action;
use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use rex_i18n;
use rex_sql;
use rex_yform_manager_table;

use function addcslashes;
use function array_map;
use function implode;
use function is_scalar;
use function mb_substr;
use function strip_tags;
use function trim;

/**
 * YForm records – text fields of all tables the user may see, or the ID. Without input (only with "y:")
 * the newest records per table.
 */
final class YFormProvider implements Provider
{
    /** Results per table */
    private const PER_TABLE = 8;

    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('quickbar_group_yform');
    }

    public function search(Query $query): iterable
    {
        if ($query->isEmpty() && !$query->scoped) {
            return;
        }
        foreach (YFormTables::visible($query->user) as $table) {
            $columns = YFormTables::textColumns($table);
            foreach ($this->records($table, $columns, $query) as $record) {
                $item = $this->item($table, $columns, $record, $query);
                if (null !== $item) {
                    yield $item;
                }
            }
        }
    }

    /**
     * @param list<string> $columns
     * @return list<array<string, mixed>>
     */
    private function records(rex_yform_manager_table $table, array $columns, Query $query): array
    {
        $sql = rex_sql::factory();
        $select = implode(', ', array_map([$sql, 'escapeIdentifier'], ['id', ...$columns]));
        $from = ' FROM ' . $sql->escapeIdentifier($table->getTableName());
        if ($query->isEmpty()) {
            return $sql->getArray('SELECT ' . $select . $from . ' ORDER BY id DESC LIMIT 3');
        }
        if (!$columns && !$query->isId()) {
            return [];
        }
        // every search term must occur in one of the text columns (or be the ID)
        $where = [];
        $params = [];
        foreach ($query->words as $word) {
            $any = [];
            foreach ($columns as $column) {
                $any[] = $sql->escapeIdentifier($column) . ' LIKE ?';
                $params[] = '%' . addcslashes($word, '%_\\') . '%';
            }
            if ($query->isId()) {
                $any[] = 'id = ?';
                $params[] = (int) $word;
            }
            $where[] = '(' . implode(' OR ', $any) . ')';
        }

        return $sql->getArray('SELECT ' . $select . $from . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT ' . self::PER_TABLE, $params);
    }

    /**
     * @param list<string> $columns
     * @param array<string, mixed> $record
     */
    private function item(rex_yform_manager_table $table, array $columns, array $record, Query $query): ?Item
    {
        $id = (int) $record['id'];
        // all texts of the record for relevance; the first filled one is the title
        $texts = [];
        foreach ($columns as $column) {
            $value = $record[$column] ?? null;
            if (is_scalar($value) && '' !== trim((string) $value)) {
                $texts[] = trim(strip_tags((string) $value));
            }
        }
        $title = mb_substr($texts[0] ?? ('ID ' . $id), 0, 120);
        $score = $query->isId() ? 1000 : $query->score($title, implode(' ', $texts));
        if (0 === $score) {
            return null;
        }
        $canEdit = YFormTables::canEdit($table, $query->user);

        return new Item(
            title: $title,
            url: YFormTables::url($table, ['func' => 'edit', 'data_id' => $id]),
            meta: YFormTables::label($table) . ' · ID ' . $id,
            icon: YFormTables::icon($table),
            badge: $canEdit ? null : rex_i18n::msg('quickbar_yform_readonly'),
            actions: [new Action(rex_i18n::msg('quickbar_yform_table'), YFormTables::url($table), 'rex-icon rex-icon-table')],
            score: $score,
        );
    }
}
