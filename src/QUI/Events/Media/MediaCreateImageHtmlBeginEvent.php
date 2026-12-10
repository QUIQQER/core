<?php

namespace QUI\Events\Media;

final readonly class MediaCreateImageHtmlBeginEvent
{
    /**
     * @param array<array-key, mixed> $attributes
     */
    public function __construct(
        public string $src,
        public array $attributes
    ) {
    }
}
