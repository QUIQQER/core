<?php

namespace QUI\Events\Projects;

final readonly class ProjectConfigSaveEvent
{
    /**
     * @param array<array-key, mixed> $config
     * @param array<array-key, mixed> $params
     */
    public function __construct(
        public string $projectName,
        public array $config,
        public array $params
    ) {
    }
}
