<?php

namespace QUI\Events\MCP;

use QUI\Projects\Site\Edit;

final class McpSiteUpdateAttributesEvent
{
    /** @param array<array-key, mixed> $attributes */
    public function __construct(
        public readonly Edit $Site,
        private array $attributes
    ) {
    }

    /** @return array<array-key, mixed> */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /** @param array<array-key, mixed> $attributes */
    public function setAttributes(array $attributes): void
    {
        $this->attributes = $attributes;
    }
}
