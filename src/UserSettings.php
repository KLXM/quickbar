<?php

namespace Klxm\Quickbar;

use Redaxo\Core\Backend\Appearance as CoreAppearance;
use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Security\User;
use Redaxo\Core\Translation\I18n;

use function asort;
use function in_array;
use function preg_match;

/**
 * Settings of the core user, changed from the menu of the top bar like on the profile page: colour scheme (light, dark,
 * automatic), backend language and start page after login. Written to rex_user.
 */
final class UserSettings
{
    public const array SCHEMES = ['auto', 'light', 'dark'];

    /** @return array{scheme: string, schemeForced: bool, language: string, languages: array<string, string>, startPage: string, startPages: array<string, string>} */
    public static function get(User $user): array
    {
        $languages = [];
        foreach (I18n::getLocales() as $locale) {
            $languages[$locale] = I18n::rawMsgInLocale('lang', $locale);
        }
        asort($languages);
        $pages = [];
        foreach (Controller::getPages() as $key => $page) {
            if ($page->hasNavigation() && !$page->isHidden()) {
                $pages[$key] = $page->getTitle();
            }
        }
        asort($pages);

        return [
            'scheme' => in_array($user->theme, ['light', 'dark'], true) ? $user->theme : 'auto',
            'schemeForced' => null !== CoreAppearance::$forcedTheme,
            'language' => (string) $user->language,
            'languages' => $languages,
            'startPage' => (string) $user->startPage,
            'startPages' => $pages,
        ];
    }

    /** Store one setting; false for an unknown or invalid value */
    public static function save(User $user, string $setting, string $value): bool
    {
        $column = match ($setting) {
            'scheme' => in_array($value, self::SCHEMES, true) && null === CoreAppearance::$forcedTheme ? 'theme' : null,
            'language' => '' === $value || in_array($value, I18n::getLocales(), true) ? 'language' : null,
            'startPage' => '' === $value || 1 === preg_match('~^[a-z0-9_]+(?:/[a-z0-9_]+)*$~', $value) ? 'startpage' : null,
            default => null,
        };
        if (null === $column) {
            return false;
        }
        $stored = 'theme' === $column && 'auto' === $value ? null : ('' === $value ? null : $value);
        Sql::factory()->setTable('rex_user')->setWhere(['id' => $user->id])->setValue($column, $stored)->addGlobalUpdateFields()->update();
        User::clearInstance($user->id);

        return true;
    }
}
