<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final readonly class SiteSaveAjaxBeginEvent
{
    public function __construct(public Site $Site)
    {
    }
}
