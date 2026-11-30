<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Listing;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListQuery;
use PHPUnit\Framework\TestCase;

/**
 * An inbox query lists every observation of its tab unless it asks for the flagged ones only
 */
class ObservationListQueryTest extends TestCase
{
    public function testAQueryListsEveryObservationOfTheTabByDefault(): void
    {
        self::assertFalse((new ObservationListQuery(ObservationStatus::Waiting))->isFlaggedOnly());
    }

    public function testAQueryMayAskForTheFlaggedObservationsOnly(): void
    {
        $query = new ObservationListQuery(ObservationStatus::Waiting, ' hj ', 0, 50, true);

        self::assertTrue($query->isFlaggedOnly());
        self::assertSame('hj', $query->getSearch());
    }
}
