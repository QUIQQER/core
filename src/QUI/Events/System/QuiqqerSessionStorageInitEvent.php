<?php

namespace QUI\Events\System;

use QUI\Session;

final class QuiqqerSessionStorageInitEvent
{
    /** @param array<string, mixed> $storageOptions */
    public function __construct(
        public readonly Session $Session,
        private array $storageOptions
    ) {
    }

    /** @return array<string, mixed> */
    public function getStorageOptions(): array
    {
        return $this->storageOptions;
    }

    /** @param array<string, mixed> $storageOptions */
    public function setStorageOptions(array $storageOptions): void
    {
        $this->storageOptions = $storageOptions;
    }
}
