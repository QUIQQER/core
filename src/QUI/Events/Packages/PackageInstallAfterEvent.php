<?php

namespace QUI\Events\Packages;

use QUI\Package\Package;

final readonly class PackageInstallAfterEvent
{
    public function __construct(public Package $Package)
    {
    }
}
