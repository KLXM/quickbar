<?php

namespace Klxm\Quickbar\Domain;

use rex_addon;
use rex_extension;
use rex_extension_point;
use rex_yrewrite;
use Throwable;

use function array_search;
use function class_exists;
use function count;
use function in_array;
use function is_array;

/**
 * Website domains: those of YRewrite (if installed, with more than the default domain) – and whatever addons add or
 * change via the extension point QUICKBAR_DOMAINS (subject: list of {@see Domain}):
 *
 *     rex_extension::register('QUICKBAR_DOMAINS', static function (rex_extension_point $ep): array {
 *         $domains = $ep->getSubject();
 *         $domains[] = new Domain('example', 'example.com', 12, 'https://example.com/');
 *         return $domains;
 *     });
 */
final class Domains
{
    /** @var array<string, Domain>|null */
    private static ?array $all = null;

    /** @return array<string, Domain> */
    public static function all(): array
    {
        if (null !== self::$all) {
            return self::$all;
        }
        self::$all = [];
        $domains = rex_extension::registerPoint(new rex_extension_point('QUICKBAR_DOMAINS', self::yrewrite()));
        foreach (is_array($domains) ? $domains : [] as $domain) {
            if ($domain instanceof Domain) {
                self::$all[$domain->key] ??= $domain;
            }
        }

        return self::$all;
    }

    /** Distinguishing only pays off with two or more domains */
    public static function multiple(): bool
    {
        return count(self::all()) > 1;
    }

    public static function get(string $key): ?Domain
    {
        return self::all()[$key] ?? null;
    }

    /**
     * Domain of a page: the one with the deepest root category in the path (or the one for the whole structure).
     *
     * @param list<int> $path categories above the page, including the page itself
     */
    public static function forPath(array $path): ?Domain
    {
        $found = null;
        $depth = -1;
        foreach (self::all() as $domain) {
            if (0 === $domain->mountId) {
                if ($depth < 0) {
                    $found = $domain;
                    $depth = 0;
                }
                continue;
            }
            $i = array_search($domain->mountId, $path, true);
            if (false !== $i && $i + 1 > $depth) {
                $found = $domain;
                $depth = $i + 1;
            }
        }

        return $found;
    }

    /**
     * Root categories of the other domains – hidden from the top level down in a domain's tree.
     *
     * @return list<int>
     */
    public static function otherMounts(Domain $domain): array
    {
        $list = [];
        foreach (self::all() as $other) {
            if ($other->key !== $domain->key && 0 !== $other->mountId && !in_array($other->mountId, $list, true)) {
                $list[] = $other->mountId;
            }
        }

        return $list;
    }

    /** @return list<Domain> domains of YRewrite (without its "default" domain) */
    private static function yrewrite(): array
    {
        if (!class_exists(rex_yrewrite::class) || !rex_addon::get('yrewrite')->isAvailable()) {
            return [];
        }
        $list = [];
        try {
            foreach (rex_yrewrite::getDomains() as $name => $domain) {
                if ('default' === $name) {
                    continue;
                }
                $list[] = new Domain((string) $name, (string) $domain->getName(), (int) $domain->getMountId(), $domain->getUrl());
            }
        } catch (Throwable) {
            return [];
        }

        return $list;
    }
}
