<?php

namespace QUI\Events\Media;

use Intervention\Image\Interfaces\ImageInterface;
use QUI\Projects\Media\Image as MediaImage;

final readonly class MediaCreateSizeCacheEvent
{
    public function __construct(
        public MediaImage $Image,
        public ImageInterface $ImageData
    ) {
    }
}
