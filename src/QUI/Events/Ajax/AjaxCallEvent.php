<?php

namespace QUI\Events\Ajax;

final readonly class AjaxCallEvent
{
    /**
     * @param array<array-key, mixed> $result
     * @param array<array-key, mixed> $params
     */
    public function __construct(
        public string $functionName,
        public array $result,
        public array $params
    ) {
    }
}
