<?php

namespace Klxm\Quickbar\Snippets;

use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use rex;
use rex_addon;
use rex_be_controller;
use rex_clang;
use rex_i18n;
use rex_sql;
use rex_url;
use rex_user;

use function array_column;
use function array_fill;
use function array_map;
use function count;
use function html_entity_decode;
use function implode;
use function mb_substr;
use function preg_replace;
use function strip_tags;
use function strtoupper;
use function trim;

/**
 * Snippets (AddOn FriendsOfREDAXO/snippets): translation strings by key or value (all languages) and snippets by
 * key, title, description or content. Without input (only with "s:") the recently changed ones.
 *
 * Permissions as in the addon: translations need snippets[translate] (or snippets[admin]), snippets
 * snippets[viewer]/[editor]/[admin]; the edit page only for editors (PHP snippets only for snippets[admin]),
 * others get the overview filtered to the snippet.
 */
final class SnippetsProvider implements Provider
{
    /** Results per kind before sorting */
    private const LIMIT = 60;

    public static function available(): bool
    {
        return rex_addon::get('snippets')->isAvailable();
    }

    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('quickbar_group_snippets');
    }

    public function search(Query $query): iterable
    {
        if (!self::available() || ($query->isEmpty() && !$query->scoped)) {
            return;
        }
        $user = $query->user;
        if (self::mayPage($user, 'snippets/translations') && self::has($user, 'translate')) {
            yield from $this->strings($query);
        }
        if (self::mayPage($user, 'snippets/overview') && self::has($user, 'viewer', 'editor')) {
            yield from $this->snippets($query, self::mayPage($user, 'snippets/edit') && self::has($user, 'editor'), self::has($user));
        }
    }

    /** @return iterable<Item> */
    private function strings(Query $query): iterable
    {
        $sql = rex_sql::factory();
        $strings = rex::getTable('snippets_string');
        $values = rex::getTable('snippets_string_value');
        $rows = $query->isEmpty()
            ? $sql->getArray('SELECT id, key_name, status FROM ' . $strings . ' ORDER BY updatedate DESC LIMIT ' . $query->limit)
            : $sql->getArray('
                SELECT s.id, s.key_name, s.status FROM ' . $strings . ' s
                WHERE s.key_name LIKE ? OR EXISTS (SELECT 1 FROM ' . $values . ' v WHERE v.string_id = s.id AND v.value LIKE ?)
                ORDER BY s.key_name LIMIT ' . self::LIMIT, [$query->like(), $query->like()]);
        if (!$rows) {
            return;
        }

        // values of all languages in one query
        $ids = array_map('intval', array_column($rows, 'id'));
        $byString = [];
        foreach ($sql->getArray('SELECT string_id, clang_id, value FROM ' . $values . ' WHERE string_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $value) {
            $byString[(int) $value['string_id']][(int) $value['clang_id']] = self::plain((string) $value['value']);
        }
        $language = self::language();

        foreach ($rows as $row) {
            $key = (string) $row['key_name'];
            $texts = $byString[(int) $row['id']] ?? [];
            $title = $texts[$language] ?? '';
            if ('' === $title) {
                foreach ($texts as $text) {
                    if ('' !== $text) {
                        $title = $text;
                        break;
                    }
                }
            }
            $title = '' !== $title ? $title : $key;
            $score = $query->score($title, $key, implode(' ', $texts));
            if (0 === $score) {
                continue;
            }
            yield new Item(
                title: mb_substr($title, 0, 160),
                url: rex_url::backendPage('snippets/translations', ['search' => $key], false),
                meta: rex_i18n::msg('quickbar_snippets_string') . ' · ' . $key,
                icon: 'rex-icon fa-language',
                badge: $row['status'] ? null : rex_i18n::msg('quickbar_snippets_inactive'),
                score: $score,
            );
        }
    }

    /** @return iterable<Item> */
    private function snippets(Query $query, bool $canEdit, bool $canEditPhp): iterable
    {
        $table = rex::getTable('snippets_snippet');
        $sql = rex_sql::factory();
        $rows = $query->isEmpty()
            ? $sql->getArray('SELECT id, key_name, title, description, content, content_type, status FROM ' . $table . ' ORDER BY updatedate DESC LIMIT ' . $query->limit)
            : $sql->getArray('
                SELECT id, key_name, title, description, content, content_type, status FROM ' . $table . '
                WHERE key_name LIKE ? OR title LIKE ? OR description LIKE ? OR content LIKE ?
                ORDER BY title LIMIT ' . self::LIMIT, [$query->like(), $query->like(), $query->like(), $query->like()]);

        foreach ($rows as $row) {
            $key = (string) $row['key_name'];
            $title = trim((string) $row['title']);
            $title = '' !== $title ? $title : $key;
            $type = (string) $row['content_type'];
            // the content counts last (and only its beginning)
            $score = $query->score($title, $key, (string) $row['description'], mb_substr(self::plain((string) $row['content']), 0, 5000));
            if (0 === $score) {
                continue;
            }
            $edit = $canEdit && ('php' !== $type || $canEditPhp);
            yield new Item(
                title: $title,
                url: $edit
                    ? rex_url::backendPage('snippets/edit', ['func' => 'edit', 'id' => (int) $row['id']], false)
                    : rex_url::backendPage('snippets/overview', ['search' => $key], false),
                meta: rex_i18n::msg('quickbar_snippets_snippet') . ' · ' . $key . ('' !== $type ? ' · ' . strtoupper($type) : ''),
                icon: 'rex-icon fa-code',
                badge: $row['status'] ? null : rex_i18n::msg('quickbar_snippets_inactive'),
                score: $score,
            );
        }
    }

    /** Language of the titles: the one matching the backend language, otherwise the start language */
    private static function language(): int
    {
        $code = rex_i18n::getLanguage();
        foreach (rex_clang::getAll() as $clang) {
            if ($clang->getCode() === $code) {
                return $clang->getId();
            }
        }

        return rex_clang::getStartId();
    }

    /** Has the user one of these snippets permissions (or snippets[admin], or is admin)? */
    private static function has(rex_user $user, string ...$perms): bool
    {
        if ($user->isAdmin() || $user->hasPerm('snippets[admin]')) {
            return true;
        }
        foreach ($perms as $perm) {
            if ($user->hasPerm('snippets[' . $perm . ']')) {
                return true;
            }
        }

        return false;
    }

    /** Page permission as in the navigation (if the backend pages are known) */
    private static function mayPage(rex_user $user, string $page): bool
    {
        $object = rex_be_controller::getPageObject($page);

        return null === $object ? $user->isAdmin() : $object->checkPermission($user);
    }

    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text))));
    }
}
