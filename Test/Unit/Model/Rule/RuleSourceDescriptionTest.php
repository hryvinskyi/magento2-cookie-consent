<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSourceDescriptionFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A source's description is whole from the start: a label, a category exactly when it holds something back, and
 * its addresses each once
 */
class RuleSourceDescriptionTest extends TestCase
{
    public function testAHeldBackDescriptionKeepsItsCategoryAndItsAddressesOnce(): void
    {
        $description = (new RuleSourceDescriptionFactoryFake())->create(
            'Video tags',
            RuleSourceStatus::HeldBack,
            'marketing',
            'Held back until marketing is allowed.',
            ['video.example.com', 'cdn.example.com', 'video.example.com'],
            'Video tags wait.'
        );

        self::assertSame('Video tags', $description->getLabel());
        self::assertSame(RuleSourceStatus::HeldBack, $description->getStatus());
        self::assertSame('marketing', $description->getCategoryCode());
        self::assertSame('Held back until marketing is allowed.', $description->getReason());
        self::assertSame(['video.example.com', 'cdn.example.com'], $description->getAddresses());
        self::assertSame('Video tags wait.', $description->getHowItWorks());
    }

    public function testOnlyAHeldBackStatusHoldsBack(): void
    {
        self::assertTrue(RuleSourceStatus::HeldBack->holdsBack());
        self::assertFalse(RuleSourceStatus::PassedThrough->holdsBack());
        self::assertFalse(RuleSourceStatus::Off->holdsBack());
    }

    /**
     * @param list<string> $addresses
     */
    #[DataProvider('refused')]
    public function testWhatIsNotWholeIsRefused(
        string $label,
        RuleSourceStatus $status,
        string $categoryCode,
        array $addresses
    ): void {
        $this->expectException(\InvalidArgumentException::class);

        (new RuleSourceDescriptionFactoryFake())->create($label, $status, $categoryCode, '', $addresses);
    }

    /**
     * @return array<string, array{0: string, 1: RuleSourceStatus, 2: string, 3: list<string>}>
     */
    public static function refused(): array
    {
        return [
            'no label' => ['', RuleSourceStatus::Off, '', []],
            'held back without a category' => ['Tags', RuleSourceStatus::HeldBack, '', []],
            'held back in a code outside the grammar' => ['Tags', RuleSourceStatus::HeldBack, 'Marketing', []],
            'passed through with a category' => ['Tags', RuleSourceStatus::PassedThrough, 'marketing', []],
            'off with a category' => ['Tags', RuleSourceStatus::Off, 'marketing', []],
            'an empty address' => ['Tags', RuleSourceStatus::Off, '', ['']],
        ];
    }
}
