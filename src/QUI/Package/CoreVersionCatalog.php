<?php

namespace QUI\Package;

use CurlHandle;
use QUI\Cache\Exception as CacheException;
use QUI\Cache\Manager as Cache;

class CoreVersionCatalog
{
    private const URL = 'https://update.quiqqer.com/p2/quiqqer/core.json';
    private const CACHE_KEY = 'quiqqer/package/quiqqer/core/release-catalog';

    /** @return array{versions: list<string>, stale: bool} */
    public function refresh(string $installedVersion): array
    {
        $cached = $this->readCache();
        $result = $this->request($cached['etag']);
        $stale = true;

        if ($result['status'] === 304 && $cached['versions'] !== []) {
            $stale = false;
        } elseif ($result['status'] === 200) {
            $versions = self::parseReleases($result['body']);

            if ($versions !== []) {
                $cached = [
                    'versions' => $versions,
                    'etag' => $result['etag']
                ];
                Cache::set(self::CACHE_KEY, $cached);
                $stale = false;
            }
        }

        $major = self::getMajorVersion($installedVersion);
        $versions = array_filter(
            $cached['versions'],
            static fn(string $version): bool => self::getMajorVersion($version) === $major
        );

        return [
            'versions' => array_values($versions),
            'stale' => $stale
        ];
    }

    public static function getMajorVersion(string $version): ?int
    {
        if (preg_match('/^dev-next-(\d+)\.x$/iD', $version, $matches)) {
            return (int)$matches[1];
        }

        if (preg_match('/^v?(\d+)(?:\.|$)/iD', $version, $matches)) {
            return (int)$matches[1];
        }

        return null;
    }

    /** @return array{versions: list<string>, etag: string} */
    private function readCache(): array
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);
        } catch (CacheException) {
            $cached = null;
        }

        $versions = $cached['versions'] ?? [];
        $etag = $cached['etag'] ?? '';

        return [
            'versions' => is_array($versions) ? array_values(array_filter($versions, is_string(...))) : [],
            'etag' => is_string($etag) ? $etag : ''
        ];
    }

    /** @return array{status: int, body: string, etag: string} */
    protected function request(string $etag): array
    {
        $Request = curl_init(self::URL);

        if ($Request === false) {
            return [
                'status' => 0,
                'body' => '',
                'etag' => ''
            ];
        }

        $responseEtag = '';
        $headers = ['Accept: application/json'];

        if ($etag !== '') {
            $headers[] = 'If-None-Match: ' . $etag;
        }

        curl_setopt_array($Request, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HEADERFUNCTION => static function (CurlHandle $Request, string $line) use (&$responseEtag): int {
                if (strncasecmp($line, 'ETag:', 5) === 0) {
                    $value = trim(substr($line, 5));

                    if (preg_match('/^(?:W\/)?"[\x21\x23-\x7e]*"$/D', $value)) {
                        $responseEtag = $value;
                    }
                }

                return strlen($line);
            }
        ]);

        $body = curl_exec($Request);

        return [
            'status' => is_string($body) ? curl_getinfo($Request, CURLINFO_RESPONSE_CODE) : 0,
            'body' => is_string($body) ? $body : '',
            'etag' => $responseEtag
        ];
    }

    /** @return list<string> */
    private static function parseReleases(string $body): array
    {
        $data = json_decode($body, true);
        $entries = $data['packages']['quiqqer/core'] ?? null;
        $versions = [];

        if (!is_array($entries)) {
            return $versions;
        }

        foreach ($entries as $entry) {
            $version = $entry['version'] ?? null;

            if (is_string($version) && preg_match('/^v?\d+(?:\.\d+){1,3}$/iD', $version)) {
                $versions[] = $version;
            }
        }

        $versions = array_unique($versions);
        usort(
            $versions,
            static fn(string $left, string $right): int => version_compare(ltrim($right, 'vV'), ltrim($left, 'vV'))
        );

        return $versions;
    }
}
