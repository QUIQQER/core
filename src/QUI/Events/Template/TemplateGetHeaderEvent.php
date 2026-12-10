<?php

namespace QUI\Events\Template;

use QUI\Template;

final readonly class TemplateGetHeaderEvent
{
    public function __construct(public Template $Template)
    {
    }
}
