<?php

namespace QUI\Events\Template;

use QUI\Interfaces\Projects\Site;
use QUI\Template;

final readonly class TemplateGetSiteTitleEvent
{
    public function __construct(
        public Template $Template,
        public Site $Site
    ) {
    }
}
