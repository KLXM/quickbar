<?php

namespace Klxm\Quickbar\ExtensionPoint;

use Klxm\Quickbar\Domain\Domain;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Website domains for the structure tree and the badges in the palette – addons with domains (fluid, yrewrite …)
 * add theirs here. The tree shows the selection only with two or more domains.
 *
 *     Extension::register(QuickbarDomains::class, static function (QuickbarDomains $ep): array {
 *         $domains = $ep->subject;
 *         foreach (YRewrite::getDomains() as $name => $domain) {
 *             $domains[] = new Domain($name, $domain->getHost(), $domain->getMountId(), $domain->getUrl());
 *         }
 *         return $domains;
 *     });
 *
 * `::class` does not load the class – so registering does no harm if Quickbar is missing.
 *
 * @extends ExtensionPoint<list<Domain>>
 */
final class QuickbarDomains extends ExtensionPoint
{
    /** @param list<Domain> $domains */
    public function __construct(array $domains = [])
    {
        parent::__construct(self::class, $domains);
    }
}
