<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Model\Admin\Declaration\CategoryRefusalPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationIslandPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerPhrases;
use Hryvinskyi\CookieConsent\Model\Admin\Declaration\TrackerRefusalPhrases;
use PHPUnit\Framework\TestCase;

/**
 * The Trackers tab's wording holds exactly the keys of its contract (`declaration-trackers-phrases.json`), which the
 * island's tests prove it asks for, each with a text, the refusals among them; the island's document is the page's
 * wording and the tab's together
 */
class TrackerPhrasesTest extends TestCase
{
    private const CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/declaration-trackers-phrases.json';
    private const PAGE_CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/declaration-phrases.json';

    public function testHoldsExactlyTheContractsKeysEachWithAText(): void
    {
        $phrases = $this->phrases()->getPhrases();

        self::assertSame($this->keys(self::CONTRACT), array_keys($phrases));
        foreach ($phrases as $key => $text) {
            self::assertNotSame('', trim($text), $key);
        }
    }

    public function testEveryRefusalAndEveryNameReasonIsWordedUnderItsPrefix(): void
    {
        $phrases = $this->phrases()->getPhrases();
        $refusals = new TrackerRefusalPhrases();

        foreach (array_keys($refusals->phrases()) as $reason) {
            self::assertArrayHasKey(TrackerRefusalPhrases::KEY_PREFIX . $reason, $phrases);
        }
        foreach (array_keys($refusals->patternPhrases()) as $reason) {
            self::assertArrayHasKey(TrackerRefusalPhrases::PATTERN_KEY_PREFIX . $reason, $phrases);
        }
    }

    public function testEveryCountedTextHasItsOneAndItsOtherForm(): void
    {
        $keys = array_keys($this->phrases()->getPhrases());

        foreach ($keys as $key) {
            if (str_ends_with($key, '.one')) {
                self::assertContains(substr($key, 0, -4) . '.other', $keys, $key);
            }
            if (str_ends_with($key, '.other')) {
                self::assertContains(substr($key, 0, -6) . '.one', $keys, $key);
            }
        }
    }

    public function testTheIslandsWordingIsThePagesAndTheTabsTogetherWithoutAKeyTwice(): void
    {
        $island = (new DeclarationIslandPhrases(
            new DeclarationPhrases(new CategoryRefusalPhrases()),
            $this->phrases()
        ))->getPhrases();
        $keys = array_merge($this->keys(self::PAGE_CONTRACT), $this->keys(self::CONTRACT));
        sort($keys);

        self::assertSame($keys, array_keys($island));
        self::assertSame($keys, array_values(array_unique($keys)), 'A key is in one part only.');
    }

    private function phrases(): TrackerPhrases
    {
        return new TrackerPhrases(new TrackerRefusalPhrases());
    }

    /**
     * @return list<string>
     */
    private function keys(string $contract): array
    {
        $decoded = json_decode((string) file_get_contents($contract), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $keys = $decoded['keys'] ?? null;
        self::assertIsArray($keys);

        $texts = [];
        foreach ($keys as $key) {
            self::assertIsString($key);
            $texts[] = $key;
        }

        return $texts;
    }
}
