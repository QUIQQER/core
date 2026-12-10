<?php

namespace QUI\Events\Http;

final readonly class RequestImageNotFoundEvent
{
    public function __construct(public string $url)
    {
    }
}
