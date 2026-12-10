<?php

namespace QUI\Events\Cache;

final readonly class CacheClearEvent
{
    public function __construct(public false | string $key)
    {
    }
}
