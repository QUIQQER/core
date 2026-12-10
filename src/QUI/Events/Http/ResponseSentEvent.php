<?php

namespace QUI\Events\Http;

use Symfony\Component\HttpFoundation\Response;

final readonly class ResponseSentEvent
{
    public function __construct(public Response $Response)
    {
    }
}
