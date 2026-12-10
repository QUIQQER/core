<?php

namespace QUI\Events\Packages;

use QUI\Package\Package;

final readonly class PackageInstallBeforeEvent
{
    public function __construct(public Package $Package)
    {
    }
}
