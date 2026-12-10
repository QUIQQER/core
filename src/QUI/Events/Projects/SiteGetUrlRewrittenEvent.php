<?php

namespace QUI\Events\Projects;

use QUI\Interfaces\Projects\Site;

final class SiteGetUrlRewrittenEvent
{
    private string | false $url;

    /**
     * @param mixed $result URL override supplied by legacy listeners
     * @param array<array-key, mixed> $params
     * @param array<array-key, mixed> $getParams
     */
    public function __construct(
        public readonly Site $Site,
        mixed $result,
        public readonly array $params,
        public readonly array $getParams
    ) {
        $this->url = empty($result) ? false : $result;
    }

    public function getUrl(): string | false
    {
        return $this->url;
    }

    public function setUrl(string | false $url): void
    {
        $this->url = $url;
    }
}
