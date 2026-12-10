<?php

namespace QUI\Events\Media;

use QUI\Projects\Media\Item as MediaItem;

final readonly class MediaSaveBeginEvent
{
    public function __construct(public MediaItem $Item)
    {
    }
}
