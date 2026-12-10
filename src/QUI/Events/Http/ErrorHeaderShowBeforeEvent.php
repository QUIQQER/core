<?php

namespace QUI\Events\Http;

final readonly class ErrorHeaderShowBeforeEvent
{
    public function __construct(
        public int $code,
        public string $url
    ) {
    }
}
