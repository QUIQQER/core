<?php

namespace QUI\Events\Packages;

final readonly class PackageUnInstallEvent
{
    public function __construct(public string $packageName)
    {
    }
}
