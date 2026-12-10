<?php

namespace QUI\Events\Ajax;

final class AjaxResultEvent
{
    public function __construct(private mixed $result)
    {
    }

    public function getResult(): mixed
    {
        return $this->result;
    }

    public function setResult(mixed $result): void
    {
        $this->result = $result;
    }
}
