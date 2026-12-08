<?php

namespace Klxm\Quickbar\YForm;

use rex_addon;
use rex_url;
use rex_user;
use rex_yform_manager_table;
use Throwable;

use function class_exists;
use function in_array;

/** YForm tables a user may see – only if YForm (with its table manager) is installed */
final class YFormTables
{
    /** Field types searched as text */
    private const TEXT_TYPES = ['text', 'textarea', 'email', 'tags'];

    public static function available(): bool
    {
        return class_exists(rex_yform_manager_table::class) && rex_addon::get('yform')->isAvailable();
    }

    /** @return list<rex_yform_manager_table> active tables the user may view */
    public static function visible(rex_user $user): array
    {
        if (!self::available()) {
            return [];
        }
        try {
            $tables = rex_yform_manager_table::getAll();
        } catch (Throwable) {
            return [];
        }
        $list = [];
        foreach ($tables as $table) {
            if ($table->isActive() && $table->isGranted('VIEW', $user)) {
                $list[] = $table;
            }
        }

        return $list;
    }

    public static function canEdit(rex_yform_manager_table $table, rex_user $user): bool
    {
        return $table->isGranted('EDIT', $user);
    }

    public static function label(rex_yform_manager_table $table): string
    {
        return $table->getNameLocalized();
    }

    /** Icon classes of a table */
    public static function icon(rex_yform_manager_table $table): string
    {
        return 'rex-icon ' . ($table->getCustomIcon() ?: 'rex-icon-module');
    }

    /** @param array<string, string|int> $params */
    public static function url(rex_yform_manager_table $table, array $params = []): string
    {
        return rex_url::backendPage('yform/manager/data_edit', ['table_name' => $table->getTableName()] + $params, false);
    }

    /**
     * Database columns of text fields (text, textarea …).
     *
     * @return list<string>
     */
    public static function textColumns(rex_yform_manager_table $table): array
    {
        $columns = [];
        foreach ($table->getValueFields() as $field) {
            if (in_array($field->getTypeName(), self::TEXT_TYPES, true) && '' !== $field->getName()) {
                $columns[] = $field->getName();
            }
        }

        return $columns;
    }
}
