<?php

namespace Klxm\Quickbar;

use Redaxo\Core\ClassDiscovery;
use Redaxo\Core\Core;
use Redaxo\Core\Log\Logger;
use Redaxo\Core\Security\User;
use Throwable;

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
 * Sources of other addons are discovered via the {@see AsQuickbarProvider} attribute. At runtime (e.g. depending on
 * configuration) it also works without the attribute:
 *
 *     Quickbar::register('news', new NewsProvider(), priority: 40, prefix: 'n');
 *     Quickbar::unregister('users');
 */
final class Quickbar
{
    /** Results per group – and when searching only one source (prefix) */
    public const int LIMIT = 6;
    public const int LIMIT_SCOPED = 30;

    /** @var array<string, array{provider: Provider|class-string<Provider>, priority: int, prefix: ?string, limit?: ?int}> */
    private static array $registered = [];

    /** @var list<string> */
    private static array $removed = [];

    public static function register(string $key, Provider $provider, int $priority = 0, ?string $prefix = null): void
    {
        self::$registered[$key] = ['provider' => $provider, 'priority' => $priority, 'prefix' => $prefix];
    }

    public static function unregister(string $key): void
    {
        unset(self::$registered[$key]);
        self::$removed[] = $key;
    }

    /**
     * All sources, highest priority first.
     *
     * @return array<string, array{provider: Provider|class-string<Provider>, priority: int, prefix: ?string, limit?: ?int}>
     */
    public static function providers(): array
    {
        $all = [];
        foreach (ClassDiscovery::getInstance()->discoverByAttribute(AsQuickbarProvider::class, Provider::class) as $class => $attr) {
            if (!isset($all[$attr->key]) || $all[$attr->key]['priority'] < $attr->priority) {
                $all[$attr->key] = ['provider' => $class, 'priority' => $attr->priority, 'prefix' => $attr->prefix, 'limit' => $attr->limit];
            }
        }
        $all = self::$registered + $all;
        foreach (self::$removed as $key) {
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
    public static function search(string $input, User $user): array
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
                if (Core::isDevMode()) {
                    throw $e;
                }
                Logger::logException($e);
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
