<?php

namespace Klxm\Quickbar;

use function array_map;

/** A result in the command palette */
final class Item
{
    /** @param list<Action> $actions */
    public function __construct(
        public string $title,
        public string $url,
        /** Second line, e.g. the path "About us › Team" */
        public ?string $meta = null,
        /** Icon classes, e.g. 'rex-icon rex-icon-article' */
        public ?string $icon = null,
        /** Short hint on the right, e.g. "offline" or the language code */
        public ?string $badge = null,
        public array $actions = [],
        /** Open in a new tab */
        public bool $external = false,
        /** Thumbnail instead of icon */
        public ?string $thumbnail = null,
        /** Relevance within the group (higher first), see Query::score() */
        public int $score = 0,
        /** Open in the popup window of the media pool (REDAXO 5: the media pool is a popup) */
        public bool $popup = false,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'url' => $this->url,
            'meta' => $this->meta,
            'icon' => $this->icon,
            'badge' => $this->badge,
            'external' => $this->external,
            'popup' => $this->popup,
            'thumbnail' => $this->thumbnail,
            'actions' => array_map(static fn (Action $a) => $a->toArray(), $this->actions),
        ];
    }
}
