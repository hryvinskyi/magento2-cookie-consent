<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Source;

use Hryvinskyi\CookieConsent\Model\Config\LifetimeRange;
use Hryvinskyi\CookieConsent\Model\Config\RecordRetentionInterface;
use Hryvinskyi\CookieConsent\Model\Config\Source\ForgetAfter;
use Hryvinskyi\CookieConsent\Model\Config\Source\LifetimeChoices;
use Hryvinskyi\CookieConsent\Model\Config\Source\ReportShares;
use Hryvinskyi\CookieConsent\Model\Config\Source\RetentionChoices;
use Hryvinskyi\CookieConsent\Model\Config\Source\UnlistedOptionLabelInterface;
use Hryvinskyi\CookieConsent\Model\Config\Source\WithdrawalBehaviours;
use Magento\Framework\Data\OptionSourceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The selects of the consent rules and the inbox offer their choices stored in the units the settings read, and
 * every stored duration stays inside the limits the settings themselves enforce
 */
class ChoiceOptionsTest extends TestCase
{
    /**
     * @return array<string, array{OptionSourceInterface, list<array{string, string}>}>
     */
    public static function sources(): array
    {
        return [
            'a choice lasts' => [
                new LifetimeChoices(),
                [['183', '6 months'], ['365', '12 months'], ['395', '13 months']],
            ],
            'keep consent records for' => [
                new RetentionChoices(),
                [['400', '13 months'], ['730', '24 months'], ['1095', '36 months'], ['1826', '60 months']],
            ],
            'report from' => [
                new ReportShares(),
                [['1', 'Every visit'], ['0.1', '1 in 10 visits'], ['0.01', '1 in 100 visits']],
            ],
            'forget a name after' => [
                new ForgetAfter(),
                [
                    ['7', '7 days without a sighting'],
                    ['30', '30 days without a sighting'],
                    ['90', '90 days without a sighting'],
                ],
            ],
            'when consent is withdrawn' => [
                new WithdrawalBehaviours(),
                [['0', 'Stop from the next page'], ['1', 'Reload the page at once']],
            ],
        ];
    }

    /**
     * @param OptionSourceInterface $source
     * @param list<array{string, string}> $expected
     */
    #[DataProvider('sources')]
    public function testTheOptionsAreExactlyTheChoices(OptionSourceInterface $source, array $expected): void
    {
        self::assertSame($expected, OptionList::pairs($source));
    }

    public function testEveryLifetimeChoiceIsALifetimeTheSettingAccepts(): void
    {
        $range = new LifetimeRange();
        foreach (OptionList::pairs(new LifetimeChoices()) as [$days]) {
            self::assertSame((int) $days, $range->days($days), $days);
        }
    }

    public function testEveryRetentionChoiceIsWithinTheRetentionsBoundsAndTheShortestIsTheFloor(): void
    {
        $shortest = PHP_INT_MAX;
        $longest = 0;
        foreach (OptionList::pairs(new RetentionChoices()) as [$days]) {
            $shortest = min($shortest, (int) $days);
            $longest = max($longest, (int) $days);
        }

        self::assertSame(RecordRetentionInterface::MIN_RETENTION_DAYS, $shortest);
        self::assertLessThanOrEqual(RecordRetentionInterface::MAX_RETENTION_DAYS, $longest);
    }

    /**
     * @return array<string, array{UnlistedOptionLabelInterface, string, string}>
     */
    public static function unlisted(): array
    {
        return [
            'a lifetime' => [new LifetimeChoices(), '180', '180 days — set outside this page'],
            'a retention' => [new RetentionChoices(), '500', '500 days — set outside this page'],
            'a share' => [new ReportShares(), '0', 'A share of 0 — set outside this page'],
            'a keep' => [new ForgetAfter(), '14', '14 days — set outside this page'],
        ];
    }

    #[DataProvider('unlisted')]
    public function testAStoredValueNoOptionListsIsWordedAsSetOutsideThePage(
        UnlistedOptionLabelInterface $labels,
        string $stored,
        string $label
    ): void {
        self::assertSame($label, (string) $labels->unlistedLabel($stored));
    }
}
