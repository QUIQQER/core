<?php

namespace QUI\Events\Icons;

use QUI\Icons\Handler as IconHandler;

final readonly class IconsInitEvent
{
    public function __construct(public IconHandler $Icons)
    {
    }
}
