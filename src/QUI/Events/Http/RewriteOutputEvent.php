<?php

namespace QUI\Events\Http;

use QUI\Rewrite;

final readonly class RewriteOutputEvent
{
    public function __construct(
        public Rewrite $Rewrite,
        public string $output
    ) {
    }
}
