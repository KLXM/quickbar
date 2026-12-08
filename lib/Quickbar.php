<?php

namespace Klxm\Quickbar;

use rex;
use rex_extension;
use rex_extension_point;
use rex_logger;
use rex_user;
use Throwable;

use function array_keys;
use function array_map;
use function array_slice;
use function is_string;
use function preg_match;
use function strtolower;
use function trim;
use function uasort;
use function usort;

/**
 * Command palette: collects the sources ({@see Provider}) and queries them.
 *
 * REDAXO 5 has no attribute discovery – sources are registered in the boot.php of an addon, best via the extension
 * point QUICKBAR_PROVIDERS (it runs only when the palette needs the sources, and does no harm without Quickbar):
 *
 *     rex_extension::register('QUICKBAR_PROVIDERS', static function (): void {
 *         Quickbar::register('news', new NewsProvider(), priority: 40, prefix: 'n');
 *         Quickbar::unregister('users');
 *     });
 */
final class Quickbar
{
    /** Results per group – and when searching only one source (prefix) */
    public const LIMIT = 6;
    public const LIMIT_SCOPED = 30;

    /** @var array<string, array{provider: Provider|class-string<Provider>, priority: int, prefix: ?string, limit: ?int}> */
    private static array $registered = [];

    /** @var array<string, true> */
    private static array $removed = [];

    private static bool $dispatched = false;

    /**
     * Adds a source. A source with the same key is replaced.
     *
     * @param Provider|class-string<Provider> $provider instance or class name (instantiated when needed)
     * @param int $priority group order, higher first (favorites 110, pages 100, commands 95, structure 90, media 80, snippets 70, YForm 60, users 50)
     * @param string|null $prefix shortcut to search only this source ("m: logo"); ">" is reserved for commands
     * @param int|null $limit results without prefix (default {@see self::LIMIT})
     */
    public static function register(string $key, Provider|string $provider, int $priority = 0, ?string $prefix = null, ?int $limit = null): void
    {
        self::$registered[$key] = ['provider' => $provider, 'priority' => $priority, 'prefix' => $prefix, 'limit' => $limit];
        unset(self::$removed[$key]);
    }

    /** Removes a source (also one that is registered later) */
    public static function unregister(string $key): void
    {
        unset(self::$registered[$key]);
        self::$removed[$key] = true;
    }

    /**
     * All sources, highest priority first.
     *
     * @return array<string, array{provider: Provider|class-string<Provider>, priority: int, prefix: ?string, limit: ?int}>
     */
    public static function providers(): array
    {
        if (!self::$dispatched) {
            // other addons register their sources here (subject: keys registered so far, return value ignored)
            self::$dispatched = true;
            rex_extension::registerPoint(new rex_extension_point('QUICKBAR_PROVIDERS', array_keys(self::$registered)));
        }
        $all = self::$registered;
        foreach (self::$removed as $key => $_) {
            unset($all[$key]);
        }
        uasort($all, static fn (array $a, array $b) => $b['priority'] <=> $a['priority']);

        return $all;
    }

    /**
     * Source prefixes for the hints in the palette.
     *
     * @return list<array{key: string, prefix: string, label: string}>
     */
    public static function prefixes(): array
    {
        $list = [];
        foreach (self::providers() as $key => $entry) {
            if (null !== $entry['prefix']) {
                $list[] = ['key' => $key, 'prefix' => $entry['prefix'], 'label' => self::instance($entry['provider'])->label()];
            }
        }

        return $list;
    }

    /**
     * Result for the input, grouped by source.
     *
     * @return array{scope: ?string, groups: list<array{key: string, label: string, items: list<array<string, mixed>>}>}
     */
    public static function search(string $input, rex_user $user): array
    {
        $providers = self::providers();
        $input = trim($input);

        // "m: logo" → only the source with prefix m; "> cache" → only commands
        $scope = null;
        if (1 === preg_match('/^(>)\s*(.*)$/su', $input, $m) || 1 === preg_match('/^([a-z]+):\s*(.*)$/iu', $input, $m)) {
            foreach ($providers as $key => $entry) {
                if (null !== $entry['prefix'] && strtolower($m[1]) === strtolower($entry['prefix'])) {
                    $scope = $key;
                    $input = $m[2];
                    break;
                }
            }
        }

        // mark favorites (star on each result)
        $favorites = Favorites::urls($user);

        $groups = [];
        foreach ($providers as $key => $entry) {
            if (null !== $scope && $scope !== $key) {
                continue;
            }
            $query = new Query($input, $user, null !== $scope ? self::LIMIT_SCOPED : ($entry['limit'] ?? self::LIMIT), null !== $scope);
            try {
                $provider = self::instance($entry['provider']);
                $items = [];
                foreach ($provider->search($query) as $item) {
                    $items[] = $item;
                }
            } catch (Throwable $e) {
                // a failing source must not break the search
                if (rex::isDebugMode()) {
                    throw $e;
                }
                rex_logger::logException($e);
                continue;
            }
            if (!$items) {
                continue;
            }
            if (!$query->isEmpty()) {
                usort($items, static fn (Item $a, Item $b) => $b->score <=> $a->score);
            }
            $items = array_slice($items, 0, $query->limit);
            $groups[] = [
                'key' => $key,
                'label' => $provider->label($query),
                'items' => array_map(static function (Item $i) use ($favorites): array {
                    $url = Favorites::normalize($i->url);

                    return $i->toArray() + ['favorite' => null !== $url && isset($favorites[$url]), 'favoritable' => null !== $url];
                }, $items),
            ];
        }

        return ['scope' => $scope, 'groups' => $groups];
    }

    /** @param Provider|class-string<Provider> $provider */
    private static function instance(Provider|string $provider): Provider
    {
        static $instances = [];
        if (!is_string($provider)) {
            return $provider;
        }

        return $instances[$provider] ??= new $provider();
    }
}
