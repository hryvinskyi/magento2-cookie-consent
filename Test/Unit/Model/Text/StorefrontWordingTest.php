<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text;

use Hryvinskyi\CookieConsent\Model\Text\Phrase\DictionaryPhraseRenderer;
use Hryvinskyi\CookieConsent\Model\Text\Phrase\PhraseRecorderInterface;
use Hryvinskyi\CookieConsent\Model\Text\Phrase\PhraseRendererFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Text\Phrase\RecordingPhraseRenderer;
use Hryvinskyi\CookieConsent\Model\Text\StorefrontWording;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\Renderer\Placeholder;
use Magento\Framework\Phrase\RendererInterface;
use PHPUnit\Framework\TestCase;

/**
 * A rendering in a store's wording: its phrases are noted in a first pass, worded for the store in one call to the
 * translator, and rendered as that wording with their placeholders in a second; the admin store renders as it is;
 * the phrase renderer in place before is back afterwards, whatever the rendering throws
 */
class StorefrontWordingTest extends TestCase
{
    /**
     * The phrase renderer in place before the test
     *
     * @var RendererInterface|null
     */
    private ?RendererInterface $previous = null;

    protected function setUp(): void
    {
        $this->previous = Phrase::getRenderer();
        Phrase::setRenderer(new Placeholder());
    }

    protected function tearDown(): void
    {
        if ($this->previous !== null) {
            Phrase::setRenderer($this->previous);
        }
    }

    public function testEveryPhraseReadsAsTheStoresWordingWithItsPlaceholdersFilled(): void
    {
        $translator = new PhraseTranslatorFake();
        $wording = new StorefrontWording($translator, $this->renderers());

        $output = $wording->render(3, static function (): string {
            return __('Cookie settings') . '|' . __('%1 cookies', 2) . '|' . __('Cookie settings');
        });

        self::assertSame('3:Cookie settings|3:2 cookies|3:Cookie settings', $output);
        self::assertSame([[3, ['Cookie settings', '%1 cookies']]], $translator->calls);
    }

    public function testThePhraseRendererInPlaceBeforeIsBackAfterwards(): void
    {
        $before = Phrase::getRenderer();
        $wording = new StorefrontWording(new PhraseTranslatorFake(), $this->renderers());

        $wording->render(3, static fn (): string => (string) __('Close'));

        self::assertSame($before, Phrase::getRenderer());
    }

    public function testTheRendererInPlaceBeforeIsBackWhenTheRenderingThrows(): void
    {
        $before = Phrase::getRenderer();
        $wording = new StorefrontWording(new PhraseTranslatorFake(), $this->renderers());

        self::assertSame('The template failed.', $this->failureOf(
            static fn (): string => $wording->render(3, [self::class, 'failingTemplate'])
        ));

        self::assertSame($before, Phrase::getRenderer());
    }

    public function testTheAdminStoreRendersOnceAsItIsAndAsksNoTranslation(): void
    {
        $translator = new PhraseTranslatorFake();
        $wording = new StorefrontWording($translator, $this->renderers());
        $runs = 0;

        $output = $wording->render(0, static function () use (&$runs): string {
            $runs++;

            return (string) __('Cookie settings');
        });

        self::assertSame('Cookie settings', $output);
        self::assertSame(1, $runs);
        self::assertSame([], $translator->calls);
    }

    /**
     * A rendering that fails, as a template that throws does
     *
     * @return string
     */
    public static function failingTemplate(): string
    {
        throw new \RuntimeException('The template failed.');
    }

    /**
     * The message of what the call threw
     *
     * @param callable():string $call
     * @return string
     */
    private function failureOf(callable $call): string
    {
        try {
            $call();
        } catch (\RuntimeException $e) {
            return $e->getMessage();
        }
        self::fail('The rendering\'s failure reaches the caller.');
    }

    /**
     * Phrase renderers created directly
     *
     * @return PhraseRendererFactoryInterface
     */
    private function renderers(): PhraseRendererFactoryInterface
    {
        return new class implements PhraseRendererFactoryInterface {
            public function recording(): PhraseRecorderInterface
            {
                return new RecordingPhraseRenderer(new Placeholder());
            }

            public function dictionary(array $wording): RendererInterface
            {
                return new DictionaryPhraseRenderer(new Placeholder(), $wording);
            }
        };
    }
}
