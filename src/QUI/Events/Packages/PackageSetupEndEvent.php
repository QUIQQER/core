<?php

namespace QUI\Events\Packages;

use QUI\Package\Package;

final readonly class PackageSetupEndEvent
{
    public function __construct(public Package $Package)
    {
    }
}
