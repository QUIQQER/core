<?php

namespace QUI\Events\Media;

final class MediaCreateImageHtmlEvent
{
    public function __construct(private string $html)
    {
    }

    public function getHtml(): string
    {
        return $this->html;
    }

    public function setHtml(string $html): void
    {
        $this->html = $html;
    }
}
