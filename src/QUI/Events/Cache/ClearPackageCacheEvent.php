<?php

namespace QUI\Events\Cache;

final readonly class ClearPackageCacheEvent
{
    public function __construct(public string $packageName)
    {
    }
}
