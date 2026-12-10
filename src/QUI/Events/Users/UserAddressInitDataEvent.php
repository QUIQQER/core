<?php

namespace QUI\Events\Users;

use QUI\Users\Address;

final class UserAddressInitDataEvent
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public readonly Address $Address,
        private array $data
    ) {
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return $this->data;
    }

    /** @param array<string, mixed> $data */
    public function setData(array $data): void
    {
        $this->data = $data;
    }
}
