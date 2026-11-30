<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Overview;

use Hryvinskyi\CookieConsent\Model\Admin\Overview\OverviewPhrases;
use PHPUnit\Framework\TestCase;

/**
 * The Overview's wording holds exactly the keys of the page's contract (`overview-phrases.json`), which the island's
 * tests prove it asks for, each with a text
 */
class OverviewPhrasesTest extends TestCase
{
    private const CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/overview-phrases.json';

    public function testHoldsExactlyTheContractsKeysEachWithAText(): void
    {
        $contract = json_decode((string) file_get_contents(self::CONTRACT), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($contract);

        $phrases = (new OverviewPhrases())->getPhrases();

        self::assertSame($contract['keys'] ?? null, array_keys($phrases));
        foreach ($phrases as $key => $text) {
            self::assertNotSame('', trim($text), $key);
        }
    }

    public function testCountedTextsCarryTheCountAsTheirFirstPlaceholder(): void
    {
        foreach ((new OverviewPhrases())->getPhrases() as $key => $text) {
            if (str_ends_with($key, '.one') || str_ends_with($key, '.other')) {
                self::assertStringContainsString('%1', $text, $key);
            }
        }
    }
}
