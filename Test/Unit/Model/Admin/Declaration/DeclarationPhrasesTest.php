<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Model\Admin\Declaration\CategoryRefusalPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationPhrases;
use PHPUnit\Framework\TestCase;

/**
 * The Declaration's wording holds exactly the keys of the page's contract (`declaration-phrases.json`), which the
 * island's tests prove it asks for, each with a text, the refusals among them
 */
class DeclarationPhrasesTest extends TestCase
{
    private const CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/declaration-phrases.json';

    public function testHoldsExactlyTheContractsKeysEachWithAText(): void
    {
        $contract = json_decode((string) file_get_contents(self::CONTRACT), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($contract);

        $phrases = $this->phrases()->getPhrases();

        self::assertSame($contract['keys'] ?? null, array_keys($phrases));
        foreach ($phrases as $key => $text) {
            self::assertNotSame('', trim($text), $key);
        }
    }

    public function testEveryRefusalIsWordedUnderItsPrefix(): void
    {
        $phrases = $this->phrases()->getPhrases();

        foreach (array_keys((new CategoryRefusalPhrases())->phrases()) as $reason) {
            self::assertArrayHasKey(CategoryRefusalPhrases::KEY_PREFIX . $reason, $phrases);
        }
    }

    public function testCountedTextsCarryTheCountAsTheirFirstPlaceholder(): void
    {
        foreach ($this->phrases()->getPhrases() as $key => $text) {
            if (str_ends_with($key, '.one') || str_ends_with($key, '.other')) {
                self::assertStringContainsString('%1', $text, $key);
            }
        }
    }

    private function phrases(): DeclarationPhrases
    {
        return new DeclarationPhrases(new CategoryRefusalPhrases());
    }
}
