<?php

namespace QUI\Events\Packages;

use QUI\Package\Package;

final readonly class PackageUpdateEvent
{
    public function __construct(public Package $Package)
    {
    }
}
