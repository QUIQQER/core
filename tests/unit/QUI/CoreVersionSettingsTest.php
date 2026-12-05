<?php

namespace QUI;

use DOMDocument;
use DOMElement;
use DOMXPath;
use PHPUnit\Framework\TestCase;
use QUI\Cache\Manager as Cache;
use QUI\Package\CoreVersionCatalog;
use QUI\Package\Manager;
use QUI\Utils\XML\DOMParser;

final class CoreVersionSettingsTest extends TestCase
{
    public function testCatalogFiltersReleasesAndKeepsTheLastResultOnNotModifiedOrTimeout(): void
    {
        $cacheKey = 'quiqqer/package/quiqqer/core/release-catalog';
        Cache::clear($cacheKey);

        $Catalog = $this->getMockBuilder(CoreVersionCatalog::class)->onlyMethods(['request'])->getMock();
        $requestedEtags = [];
        $Catalog->expects(self::exactly(3))->method('request')->willReturnCallback(
            static function (string $etag) use (&$requestedEtags): array {
                $requestedEtags[] = $etag;

                return match (count($requestedEtags)) {
                    1 => [
                        'status' => 200,
                        'body' => json_encode([
                            'packages' => [
                                'quiqqer/core' => [
                                    ['version' => '2.9.0'],
                                    ['version' => '2.10.0'],
                                    ['version' => 'dev-next-2.x'],
                                    ['version' => '3.0.0'],
                                    ['version' => '2.11.0-beta.1']
                                ]
                            ]
                        ], JSON_THROW_ON_ERROR),
                        'etag' => '"releases-v1"'
                    ],
                    default => [
                        'status' => count($requestedEtags) === 2 ? 304 : 0,
                        'body' => '',
                        'etag' => ''
                    ]
                };
            }
        );

        try {
            $first = $Catalog->refresh('dev-next-2.x');
            self::assertSame([
                'versions' => ['2.10.0', '2.9.0'],
                'stale' => false
            ], $first);
            self::assertSame($first, $Catalog->refresh('2.39.0'));
            self::assertSame([
                'versions' => $first['versions'],
                'stale' => true
            ], $Catalog->refresh('2.39.0'));
            self::assertSame(['', '"releases-v1"', '"releases-v1"'], $requestedEtags);
        } finally {
            Cache::clear($cacheKey);
        }
    }

    public function testVersionValidationAllowsSameMajorBranchAndWildcard(): void
    {
        $Manager = $this->getMockBuilder(Manager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getVersion'])
            ->getMock();
        $Manager->method('getVersion')->willReturn('dev-next-2.x');

        $Manager->validateQuiqqerVersion('2.*');
        $Manager->validateQuiqqerVersion('2.39.*');
        $Manager->validateQuiqqerVersion('^2.39');
        $Manager->validateQuiqqerVersion('dev-next-2.x');

        $this->expectException(Exception::class);
        $Manager->validateQuiqqerVersion('2.39.* || 3.*');
    }

    public function testVersionValidationRejectsInvalidComposerSyntax(): void
    {
        $Manager = $this->getMockBuilder(Manager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getVersion'])
            ->getMock();
        $Manager->method('getVersion')->willReturn('2.39.0');

        $this->expectException(\UnexpectedValueException::class);
        $Manager->validateQuiqqerVersion('2.39.*.*.invalid');
    }

    public function testGeneralSettingsRenderTheConfiguredVersionAsAHiddenControl(): void
    {
        $file = dirname(__DIR__, 3) . '/admin/settings/conf.xml';
        $Document = new DOMDocument();
        self::assertTrue($Document->load($file));
        $XPath = new DOMXPath($Document);
        $Categories = $XPath->query('//window[@name="quiqqer"]/categories/category[@name="settings"]');
        self::assertNotFalse($Categories);
        $Category = $Categories->item(0);
        self::assertInstanceOf(DOMElement::class, $Category);
        self::assertFalse($Category->hasAttribute('require'));

        $Fields = $XPath->query('settings/*[@conf="globals.quiqqer_version"]', $Category);

        self::assertNotFalse($Fields);
        self::assertCount(1, $Fields);
        $Field = $Fields->item(0);
        self::assertInstanceOf(DOMElement::class, $Field);
        self::assertSame('false', $Field->getAttribute('label'));

        $Html = DOMParser::inputDomToString($Field);
        self::assertStringContainsString('name="globals.quiqqer_version"', $Html);
        self::assertStringContainsString('type="hidden"', $Html);
        self::assertStringContainsString('data-qui="controls/system/settings/CoreVersion"', $Html);
    }
}
