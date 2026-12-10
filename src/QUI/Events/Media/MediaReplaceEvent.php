<?php

namespace QUI\Events\Media;

use QUI\Interfaces\Projects\Media\File as MediaFile;
use QUI\Projects\Media;

final readonly class MediaReplaceEvent
{
    public function __construct(
        public Media $Media,
        public MediaFile $File
    ) {
    }
}
