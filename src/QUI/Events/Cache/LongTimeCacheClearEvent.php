<?php

namespace QUI\Events\Cache;

final readonly class LongTimeCacheClearEvent
{
    public function __construct(public false | string $key)
    {
    }
}
