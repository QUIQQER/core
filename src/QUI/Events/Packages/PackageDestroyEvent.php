<?php

namespace QUI\Events\Packages;

final readonly class PackageDestroyEvent
{
    public function __construct(public string $packageName)
    {
    }
}
