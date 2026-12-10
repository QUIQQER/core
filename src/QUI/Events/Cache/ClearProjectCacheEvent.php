<?php

namespace QUI\Events\Cache;

final readonly class ClearProjectCacheEvent
{
    public function __construct(public string $projectName)
    {
    }
}
