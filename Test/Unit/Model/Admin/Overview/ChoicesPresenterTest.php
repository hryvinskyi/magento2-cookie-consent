<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Overview;

use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Model\Admin\Overview\ChoicesPresenter;
use PHPUnit\Framework\TestCase;

/**
 * The choices of a period as the Overview page reads them, under both bases
 */
class ChoicesPresenterTest extends TestCase
{
    public function testWritesTheVisitsBasisExactlyAsTheSharedFixtureTheBrowserReads(): void
    {
        $presented = (new ChoicesPresenter())->present(OverviewFixture::choices());

        self::assertSame(OverviewFixture::at('choices'), $presented);
    }

    public function testWritesTheDecisionsBasisWithoutNoChoiceAndWithTheMomentCountingStarted(): void
    {
        $presented = (new ChoicesPresenter())->present(OverviewFixture::choices(ChoiceBasis::Decisions));

        self::assertSame('decisions', $presented['basis']);
        self::assertSame(1_788_249_600, $presented['countingSince']);
        self::assertSame(0, $presented['split']['noChoice']);
        self::assertSame(0, $presented['split']['noChoiceShare']);
        self::assertSame(
            $presented['split']['acceptAll'] + $presented['split']['custom'] + $presented['split']['rejectAll'],
            $presented['split']['total'],
            'the total is the decisions with a choice'
        );
        foreach ([...$presented['buckets'], ...$presented['stores']] as $part) {
            self::assertSame(0, $part['split']['noChoice']);
        }
        self::assertSame([1, 2, 3], array_column($presented['stores'], 'storeId'));
        self::assertSame(['preferences', 'statistics', 'marketing'], array_column($presented['categories'], 'code'));
    }
}
