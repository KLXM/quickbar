<?php

namespace Klxm\Quickbar\Domain;

/** A website domain as shown in the structure tree – added via the extension point QUICKBAR_DOMAINS */
final class Domain
{
    public function __construct(
        /** unique, e.g. the host */
        public readonly string $key,
        /** display name, e.g. "example.com" */
        public readonly string $label,
        /** category where the domain starts (0 = whole structure) */
        public readonly int $mountId = 0,
        /** URL of the start page */
        public readonly ?string $url = null,
    ) {}

    /** @return array{key: string, label: string, mount: int, url: ?string} */
    public function toArray(): array
    {
        return ['key' => $this->key, 'label' => $this->label, 'mount' => $this->mountId, 'url' => $this->url];
    }
}
