<?php

namespace QUI\Events\Http;

use QUI\Rewrite;

final readonly class RequestEvent
{
    public function __construct(
        public Rewrite $Rewrite,
        public string $url
    ) {
    }
}
