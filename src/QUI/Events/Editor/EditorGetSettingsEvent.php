<?php

namespace QUI\Events\Editor;

use QUI\Projects\Project;

final class EditorGetSettingsEvent
{
    /** @param array<string, mixed> $settings */
    public function __construct(
        public readonly Project $Project,
        private array $settings
    ) {
    }

    /** @return array<string, mixed> */
    public function getSettings(): array
    {
        return $this->settings;
    }

    /** @param array<string, mixed> $settings */
    public function setSettings(array $settings): void
    {
        $this->settings = $settings;
    }
}
