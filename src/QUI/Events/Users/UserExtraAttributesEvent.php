<?php

namespace QUI\Events\Users;

use QUI\Interfaces\Users\User;

final class UserExtraAttributesEvent
{
    /** @param array<int, array<string, mixed>> $attributes */
    public function __construct(
        public readonly User $User,
        private array $attributes
    ) {
    }

    /** @return array<int, array<string, mixed>> */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /** @param array<int, array<string, mixed>> $attributes */
    public function setAttributes(array $attributes): void
    {
        $this->attributes = $attributes;
    }
}
