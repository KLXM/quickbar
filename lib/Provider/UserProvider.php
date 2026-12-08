<?php

namespace Klxm\Quickbar\Provider;

use Klxm\Quickbar\Item;
use Klxm\Quickbar\Provider;
use Klxm\Quickbar\Query;
use rex;
use rex_i18n;
use rex_sql;
use rex_url;

/** Users – only with the user management permission; administrators only for administrators */
final class UserProvider implements Provider
{
    public function label(?Query $query = null): string
    {
        return rex_i18n::msg('quickbar_group_users');
    }

    public function search(Query $query): iterable
    {
        $user = $query->user;
        if (!$user->hasPerm('users[]') || ($query->isEmpty() && !$query->scoped)) {
            return;
        }
        $table = rex::getTable('user');
        $where = $user->isAdmin() ? '' : ' AND admin = 0';
        $rows = $query->isEmpty()
            ? rex_sql::factory()->getArray('SELECT id, name, login, email, status, admin FROM ' . $table . ' WHERE 1' . $where . ' ORDER BY lastlogin DESC LIMIT 30')
            : rex_sql::factory()->getArray(
                'SELECT id, name, login, email, status, admin FROM ' . $table . ' WHERE (name LIKE ? OR login LIKE ? OR email LIKE ?)' . $where . ' LIMIT 60',
                [$query->like(), $query->like(), $query->like()],
            );

        foreach ($rows as $row) {
            $name = (string) ($row['name'] ?: $row['login']);
            $score = $query->score($name, (string) $row['login'], (string) $row['email']);
            if (0 === $score) {
                continue;
            }
            yield new Item(
                title: $name,
                url: rex_url::backendPage('users/users', ['user_id' => (int) $row['id']], false),
                meta: $row['login'] . ($row['email'] ? ' · ' . $row['email'] : ''),
                icon: $row['status'] ? 'rex-icon rex-icon-user' : 'rex-icon rex-icon-user-inactive',
                badge: $row['admin'] ? rex_i18n::msg('quickbar_admin') : null,
                score: $score,
            );
        }
    }
}
