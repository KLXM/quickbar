<?php

namespace Klxm\Quickbar;

/** Additional action on a result (e.g. "View" or "Metadata") – reachable with the right arrow key or the mouse */
final readonly class Action
{
    public function __construct(
        public string $label,
        public string $url,
        /** Icon classes, e.g. 'rex-icon rex-icon-view' */
        public ?string $icon = null,
        /** Open in a new tab (e.g. website) */
        public bool $external = false,
    ) {}

    /** @return array<string, string|bool|null> */
    public function toArray(): array
    {
        return ['label' => $this->label, 'url' => $this->url, 'icon' => $this->icon, 'external' => $this->external];
    }
}
