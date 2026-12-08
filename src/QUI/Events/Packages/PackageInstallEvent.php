<?php

namespace QUI\Events\Packages;

use QUI\Package\Package;

final readonly class PackageInstallEvent
{
    public function __construct(public Package $Package)
    {
    }
}
