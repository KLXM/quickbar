<?php

namespace Klxm\Quickbar;

use Attribute;

/**
 * Registers a {@see Provider} class for the command palette.
 *
 *  - key       unique key (overrides a source with the same key and lower priority)
 *  - priority  group order, higher values first (pages 100, structure 90, media 80, users 50)
 *  - prefix    shortcut to search only this source: "m: logo" (letters); ">" is reserved for commands
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AsQuickbarProvider
{
    public function __construct(
        public string $key,
        public int $priority = 0,
        public ?string $prefix = null,
        /** Results without prefix (default {@see Quickbar::LIMIT}) */
        public ?int $limit = null,
    ) {}
}
