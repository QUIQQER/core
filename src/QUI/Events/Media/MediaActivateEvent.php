<?php

namespace QUI\Events\Media;

use QUI\Projects\Media\Item as MediaItem;

final readonly class MediaActivateEvent
{
    public function __construct(public MediaItem $Item)
    {
    }
}
