<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final readonly class SiteSaveAjaxEndEvent
{
    public function __construct(public Site $Site)
    {
    }
}
