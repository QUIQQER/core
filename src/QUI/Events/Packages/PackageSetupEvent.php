<?php

namespace QUI\Events\Packages;

use QUI\Package\Package;

final readonly class PackageSetupEvent
{
    public function __construct(public Package $Package)
    {
    }
}
