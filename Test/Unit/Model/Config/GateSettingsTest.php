<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\GateSettings;
use Hryvinskyi\CookieConsent\Model\Config\SkipPathRules;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;

/**
 * The blocking switch and the never-block pages are read for a store, and a stored line that is not a page path is
 * dropped and logged once, without its text
 */
class GateSettingsTest extends TestCase
{
    public function testTheSwitchIsReadForTheStore(): void
    {
        $config = new ScopeConfigFake([GateSettings::XML_PATH_ENABLED => '1']);

        self::assertTrue((new GateSettings($config, new SkipPathRules(), new LoggerFake()))->holdsBack(4));
        self::assertSame([[GateSettings::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, 4]], $config->reads);
    }

    public function testNothingStoredHoldsNothingBackAndSkipsNoPage(): void
    {
        $settings = new GateSettings(new ScopeConfigFake(), new SkipPathRules(), new LoggerFake());

        self::assertFalse($settings->holdsBack(1));
        self::assertSame([], $settings->skipPaths(1));
    }

    public function testAValidListIsReadForTheStoreAsDistinctPathsInOrder(): void
    {
        $config = new ScopeConfigFake([
            GateSettings::XML_PATH_SKIP_PATHS => "/checkout\n\n /customer/account \n/checkout",
        ]);
        $logger = new LoggerFake();

        self::assertSame(
            ['/checkout', '/customer/account'],
            (new GateSettings($config, new SkipPathRules(), $logger))->skipPaths(4)
        );
        self::assertSame([[GateSettings::XML_PATH_SKIP_PATHS, ScopeInterface::SCOPE_STORE, 4]], $config->reads);
        self::assertSame([], $logger->records);
    }

    public function testInvalidLinesAreDroppedAndLoggedOncePerStoreWithoutTheirText(): void
    {
        $config = new ScopeConfigFake([
            GateSettings::XML_PATH_SKIP_PATHS => "/checkout\nsecret-page\n/a?token=secret\n/b#x\n/"
                . str_repeat('a', 255),
        ]);
        $logger = new LoggerFake();
        $settings = new GateSettings($config, new SkipPathRules(), $logger);

        $first = $settings->skipPaths(4);
        $again = $settings->skipPaths(4);
        $otherStore = $settings->skipPaths(5);

        self::assertSame(['/checkout'], $first);
        self::assertSame(['/checkout'], $again);
        self::assertSame(['/checkout'], $otherStore);

        self::assertCount(2, $logger->records);
        self::assertSame(['store_id' => 4, 'ignored_lines' => 4], $logger->records[0]['context']);
        self::assertSame(['store_id' => 5, 'ignored_lines' => 4], $logger->records[1]['context']);
        self::assertStringNotContainsString('secret', json_encode($logger->records, JSON_THROW_ON_ERROR));
    }

    public function testPathsPastTheLimitAreDropped(): void
    {
        $paths = array_map(static fn (int $i): string => '/page-' . $i, range(1, 52));
        $logger = new LoggerFake();
        $settings = new GateSettings(
            new ScopeConfigFake([GateSettings::XML_PATH_SKIP_PATHS => implode("\n", $paths)]),
            new SkipPathRules(),
            $logger
        );

        self::assertSame(array_slice($paths, 0, SkipPathRules::MAX_PATHS), $settings->skipPaths(1));
        self::assertSame(['store_id' => 1, 'ignored_lines' => 2], $logger->records[0]['context'] ?? null);
    }

    public function testAValueThatIsNotTextReadsAsNoPage(): void
    {
        $settings = new GateSettings(
            new ScopeConfigFake([GateSettings::XML_PATH_SKIP_PATHS => ['/checkout']]),
            new SkipPathRules(),
            new LoggerFake()
        );

        self::assertSame([], $settings->skipPaths(1));
    }
}
