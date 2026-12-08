<?php

namespace QUI\Events\Http;

use QUI\Rewrite;

final readonly class RewriteOutputBeginEvent
{
    public function __construct(
        public Rewrite $Rewrite,
        public string $output
    ) {
    }
}
