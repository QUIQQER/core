<?php

namespace QUI\Events\Ajax;

final readonly class AjaxCallBeforeEvent
{
    /**
     * @param array<array-key, mixed> $params
     */
    public function __construct(
        public string $functionName,
        public array $params
    ) {
    }
}
