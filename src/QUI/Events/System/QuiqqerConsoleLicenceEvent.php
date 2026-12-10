<?php

namespace QUI\Events\System;

final readonly class QuiqqerConsoleLicenceEvent
{
    public function __construct(public string $packageName)
    {
    }
}
