<?php

namespace QUI\Events\Media;

use QUI\Projects\Media;

final readonly class MediaReplaceBeginEvent
{
    /**
     * @param array<array-key, mixed> $data
     */
    public function __construct(
        public Media $Media,
        public int $id,
        public array $data
    ) {
    }
}
