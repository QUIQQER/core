<?php

namespace QUI\Events\Http;

final readonly class ErrorHeaderShowAfterEvent
{
    public function __construct(
        public int $code,
        public string $url
    ) {
    }
}
