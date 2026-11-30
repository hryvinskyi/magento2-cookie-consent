<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Factory;

use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Catalog\Factory\KnownTrackersResultFactoryAdapter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\GeneratedCatalogFactoryStandIn;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackersResultInterfaceFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The adapter hands the generated factory both lists under the result's constructor parameter names
 */
class KnownTrackersResultFactoryAdapterTest extends TestCase
{
    public function testBothListsReachTheResultUnderTheirParameterNames(): void
    {
        GeneratedCatalogFactoryStandIn::standIn();
        $generated = new KnownTrackersResultInterfaceFactoryFake();
        $entries = new KnownTrackerFactoryFake();
        $declared = [$entries->entry('a')];
        $skipped = [['entry' => $entries->entry('b'), 'reason' => TrackerRuleReason::PatternTaken]];

        (new KnownTrackersResultFactoryAdapter($generated))->create($declared, $skipped);

        self::assertSame([['declared' => $declared, 'skipped' => $skipped]], $generated->created);
    }
}
