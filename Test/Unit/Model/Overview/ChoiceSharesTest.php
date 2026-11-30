<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Overview;

use Hryvinskyi\CookieConsent\Model\Overview\ChoiceShares;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The split's arithmetic on both bases: totals, "No choice", the shares rounded together to 100, the signal share
 */
class ChoiceSharesTest extends TestCase
{
    public function testOnTheVisitsBasisTheTotalIsTheAskedVisitsAndNoChoiceIsWhatTheChoicesLeave(): void
    {
        $split = (new ChoiceShares())->split(50, 10, 20, 100, 25);

        self::assertSame(100, $split['total']);
        self::assertSame(20, $split['no_choice']);
        self::assertSame(
            [50, 10, 20, 20],
            [$split['accept_all_share'], $split['custom_share'], $split['reject_all_share'], $split['no_choice_share']]
        );
        self::assertSame(20, $split['signal_share'], '25 of the 100 asked and 25 signal visits');
    }

    public function testOnTheDecisionsBasisTheTotalIsTheThreeChoicesAndThereIsNoNoChoice(): void
    {
        $split = (new ChoiceShares())->split(6, 2, 2, null, 10);

        self::assertSame(10, $split['total']);
        self::assertSame(0, $split['no_choice']);
        self::assertSame(
            [60, 20, 20, 0],
            [$split['accept_all_share'], $split['custom_share'], $split['reject_all_share'], $split['no_choice_share']]
        );
        self::assertSame(50, $split['signal_share'], '10 of the 10 choices and 10 signal decisions');
    }

    public function testNoChoiceIsNeverNegativeWhenTheChoicesOutnumberTheAskedVisits(): void
    {
        $split = (new ChoiceShares())->split(30, 10, 20, 40, 0);

        self::assertSame(60, $split['total']);
        self::assertSame(0, $split['no_choice']);
        self::assertSame(100, $split['accept_all_share'] + $split['custom_share'] + $split['reject_all_share']);
    }

    /**
     * @return array<string, array{int, int, int, int|null}>
     */
    public static function awkwardThirds(): array
    {
        return [
            'three equal parts' => [1, 1, 1, null],
            'sevenths' => [1, 2, 4, null],
            'with no choice' => [1, 1, 1, 7],
            'one big part' => [997, 1, 1, 1000],
            'large counts' => [333333, 333333, 333334, 1000003],
        ];
    }

    /**
     * @param int $accept
     * @param int $custom
     * @param int $reject
     * @param int|null $asked
     */
    #[DataProvider('awkwardThirds')]
    public function testTheFourSharesAlwaysAddUpToExactlyOneHundred(
        int $accept,
        int $custom,
        int $reject,
        ?int $asked
    ): void {
        $split = (new ChoiceShares())->split($accept, $custom, $reject, $asked, 0);

        self::assertSame(
            100,
            $split['accept_all_share'] + $split['custom_share'] + $split['reject_all_share']
                + $split['no_choice_share']
        );
    }

    public function testThePointsLeftOverGoToTheLargestRemaindersTheEarlierPartFirst(): void
    {
        $split = (new ChoiceShares())->split(1, 1, 1, null, 0);

        self::assertSame(
            [34, 33, 33],
            [$split['accept_all_share'], $split['custom_share'], $split['reject_all_share']]
        );

        $sevenths = (new ChoiceShares())->split(1, 2, 4, null, 0);
        self::assertSame(
            [14, 29, 57],
            [$sevenths['accept_all_share'], $sevenths['custom_share'], $sevenths['reject_all_share']],
            '14.29, 28.57 and 57.14: the one point left goes to 28.57'
        );
    }

    /**
     * @return array<string, array{int|null}>
     */
    public static function bases(): array
    {
        return ['visits' => [0], 'decisions' => [null]];
    }

    #[DataProvider('bases')]
    public function testAnEmptyTotalGivesEveryShareZero(?int $asked): void
    {
        $split = (new ChoiceShares())->split(0, 0, 0, $asked, 12);

        self::assertSame(
            [
                'total' => 0,
                'no_choice' => 0,
                'accept_all_share' => 0,
                'custom_share' => 0,
                'reject_all_share' => 0,
                'no_choice_share' => 0,
                'signal_share' => 0,
            ],
            $split
        );
    }

    public function testAShareIsRoundedHalfUpAndNeverDividesByZero(): void
    {
        $shares = new ChoiceShares();

        self::assertSame(0, $shares->share(0, 0));
        self::assertSame(1, $shares->share(1, 200), '0.5 rounds up');
        self::assertSame(0, $shares->share(1, 201));
        self::assertSame(67, $shares->share(2, 3));
        self::assertSame(100, $shares->share(3, 3));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function partsLargerThanTheirWhole(): array
    {
        return ['of a whole' => [4, 3], 'of nothing' => [5, 0]];
    }

    #[DataProvider('partsLargerThanTheirWhole')]
    public function testAPartLargerThanItsWholeIsRefusedNotCapped(int $part, int $whole): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new ChoiceShares())->share($part, $whole);
    }

    public function testANegativeCountIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new ChoiceShares())->split(1, -1, 0, null, 0);
    }
}
