<?php

namespace QUI\Events\System;

final class QuiqqerConsoleLicenceListEvent
{
    /** @param array<array-key, mixed> $rows */
    public function __construct(private array $rows)
    {
    }

    /** @return array<array-key, mixed> */
    public function getRows(): array
    {
        return $this->rows;
    }

    /** @param array<array-key, mixed> $rows */
    public function setRows(array $rows): void
    {
        $this->rows = $rows;
    }
}
