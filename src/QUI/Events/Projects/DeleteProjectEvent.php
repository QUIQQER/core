<?php

namespace QUI\Events\Projects;

final readonly class DeleteProjectEvent
{
    public function __construct(public string $projectName)
    {
    }
}
