<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Data;

use Hryvinskyi\CookieConsent\Model\Data\BannerTexts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The banner's wording keeps what it was given and refuses an empty text; only the privacy address may be empty
 */
class BannerTextsTest extends TestCase
{
    public function testItKeepsEveryTextAndAnEmptyPrivacyAddress(): void
    {
        $texts = new BannerTexts('T', 'M', 'A', 'R', 'C', 'L', '', 'RT', 'RM', 'S', 'D');

        self::assertSame(
            ['T', 'M', 'A', 'R', 'C', 'L', '', 'RT', 'RM', 'S', 'D'],
            [
                $texts->getTitle(),
                $texts->getMessage(),
                $texts->getAcceptLabel(),
                $texts->getRejectLabel(),
                $texts->getChooseLabel(),
                $texts->getLinkText(),
                $texts->getPrivacyUrl(),
                $texts->getRenewalTitle(),
                $texts->getRenewalMessage(),
                $texts->getSignalNotice(),
                $texts->getSavedMessage(),
            ]
        );
    }

    #[DataProvider('emptyTexts')]
    public function testAnEmptyTextIsRefused(int $position, string $name): void
    {
        $arguments = ['T', 'M', 'A', 'R', 'C', 'L', 'https://shop.example/privacy', 'RT', 'RM', 'S', 'D'];
        $arguments[$position] = ' ';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"' . $name . '"');

        new BannerTexts(...$arguments);
    }

    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function emptyTexts(): array
    {
        return [
            'title' => [0, 'title'],
            'message' => [1, 'message'],
            'accept' => [2, 'acceptLabel'],
            'reject' => [3, 'rejectLabel'],
            'choose' => [4, 'chooseLabel'],
            'link' => [5, 'linkText'],
            'renewal title' => [7, 'renewalTitle'],
            'renewal message' => [8, 'renewalMessage'],
            'signal notice' => [9, 'signalNotice'],
            'saved' => [10, 'savedMessage'],
        ];
    }
}
