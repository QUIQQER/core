<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;
use QUI\Users\Address;

final class UserAddressSaveBeforeEvent
{
    /** @param array<string, mixed> $dbData */
    public function __construct(
        public readonly Address $Address,
        public readonly User $User,
        private array $dbData
    ) {
    }

    /** @return array<string, mixed> */
    public function getDbData(): array
    {
        return $this->dbData;
    }

    /** @param array<string, mixed> $dbData */
    public function setDbData(array $dbData): void
    {
        $this->dbData = $dbData;
    }
}
