<?php

namespace Klxm\Quickbar\Domain;

use Klxm\Quickbar\ExtensionPoint\QuickbarDomains;
use Redaxo\Core\ExtensionPoint\Extension;

use function array_search;
use function count;
use function in_array;

/** Domains that addons add via {@see QuickbarDomains} */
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
        foreach (Extension::dispatch(new QuickbarDomains()) as $domain) {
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
}
