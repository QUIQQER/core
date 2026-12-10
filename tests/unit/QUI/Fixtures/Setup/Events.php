<?php

namespace QUITests\Fixtures\Setup;

class Events
{
    public function fireEvent(string $event): void
    {
    }

    public function dispatch(object $event): object
    {
        return $event;
    }
}
