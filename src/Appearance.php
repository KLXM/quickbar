<?php

namespace Klxm\Quickbar;

use Redaxo\Core\Security\User;

use function in_array;
use function is_array;
use function max;
use function min;
use function round;

/**
 * Look of the backend per user: color theme (assets/quickbar-themes.css replaces color tokens of the core) and font
 * size, buttons coloured by meaning. Stored in the addon's configuration per user; written as data-qb-theme / data-qb-scale / data-qb-buttons on <html>.
 */
final class Appearance
{
    /** Themes in the order of the menu; 'default' = the colors of the core */
    public const array THEMES = ['default', 'fluid', 'sand', 'blue', 'green', 'petrol', 'mauve', 'white', 'contrast'];

    public const int SCALE_MIN = 85;
    public const int SCALE_MAX = 130;
    public const int SCALE_STEP = 5;

    /** Defaults: colours of the core, 100 %, buttons coloured by meaning (save green, delete red) */
    public const array DEFAULTS = ['theme' => 'default', 'scale' => 100, 'buttons' => true];

    /** @return array{theme: string, scale: int, buttons: bool} */
    public static function get(User $user): array
    {
        $stored = QuickbarAddon::instance()->getConfig(self::key($user), []);
        $stored = is_array($stored) ? $stored : [];

        return ['theme' => self::theme((string) ($stored['theme'] ?? '')), 'scale' => self::scale((int) ($stored['scale'] ?? 100)),
            'buttons' => (bool) ($stored['buttons'] ?? self::DEFAULTS['buttons'])];
    }

    /** @return array{theme: string, scale: int, buttons: bool} */
    public static function save(User $user, string $theme, int $scale, bool $buttons = true): array
    {
        $value = ['theme' => self::theme($theme), 'scale' => self::scale($scale), 'buttons' => $buttons];
        if (self::DEFAULTS === $value) {
            QuickbarAddon::instance()->removeConfig(self::key($user));
        } else {
            QuickbarAddon::instance()->setConfig(self::key($user), $value);
        }

        return $value;
    }

    /** Attributes for <html> ('' for the look of the core) */
    public static function htmlAttributes(User $user): string
    {
        $a = self::get($user);

        return ('default' !== $a['theme'] ? ' data-qb-theme="' . $a['theme'] . '"' : '')
            . (100 !== $a['scale'] ? ' data-qb-scale="' . $a['scale'] . '"' : '')
            . ($a['buttons'] ? ' data-qb-buttons="meaning"' : '');
    }

    private static function theme(string $theme): string
    {
        return in_array($theme, self::THEMES, true) ? $theme : 'default';
    }

    private static function scale(int $scale): int
    {
        $scale = (int) (round($scale / self::SCALE_STEP) * self::SCALE_STEP);

        return max(self::SCALE_MIN, min(self::SCALE_MAX, $scale));
    }

    private static function key(User $user): string
    {
        return 'appearance.' . $user->id;
    }
}
