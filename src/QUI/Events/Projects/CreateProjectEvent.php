<?php

namespace QUI\Events\Projects;

use QUI\Projects\Project;

final readonly class CreateProjectEvent
{
    public function __construct(public Project $Project)
    {
    }
}
