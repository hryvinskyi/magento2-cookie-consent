<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Phrase;

use Hryvinskyi\CookieConsent\Model\Text\Phrase\DictionaryPhraseRenderer;
use Hryvinskyi\CookieConsent\Model\Text\Phrase\RecordingPhraseRenderer;
use Magento\Framework\Phrase\Renderer\Placeholder;
use PHPUnit\Framework\TestCase;

/**
 * The recorder notes each source phrase once in the order first rendered and renders it untranslated; the
 * dictionary words a phrase it holds and leaves any other as it is; both fill placeholders
 */
class PhraseRenderersTest extends TestCase
{
    public function testTheRecorderNotesEachPhraseOnceAndRendersItUntranslated(): void
    {
        $recorder = new RecordingPhraseRenderer(new Placeholder());

        self::assertSame('Close', $recorder->render(['Close'], []));
        self::assertSame('3 cookies', $recorder->render(['%1 cookies'], [3]));
        self::assertSame('Close', $recorder->render(['Close'], []));

        self::assertSame(['Close', '%1 cookies'], $recorder->phrases());
    }

    public function testTheDictionaryWordsWhatItHoldsAndLeavesTheRest(): void
    {
        $dictionary = new DictionaryPhraseRenderer(
            new Placeholder(),
            ['%1 cookies' => '%1 Cookies', 'Close' => 'Schließen']
        );

        self::assertSame('Schließen', $dictionary->render(['Close'], []));
        self::assertSame('4 Cookies', $dictionary->render(['%1 cookies'], [4]));
        self::assertSame('Change', $dictionary->render(['Change'], []));
    }
}
