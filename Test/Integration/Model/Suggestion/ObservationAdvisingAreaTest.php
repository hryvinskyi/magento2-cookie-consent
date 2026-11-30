<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingRunLock;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The run refuses a storefront or web API area as the application state reports it, an emulated storefront
 * included, before it asks for the lock
 *
 * The platform's test framework sets the area code itself only for the storefront and the admin; the web API
 * areas are set by the test, the way their entry points do.
 */
#[DbIsolation(false)]
class ObservationAdvisingAreaTest extends TestCase
{
    #[AppArea('frontend')]
    public function testTheStorefrontIsRefused(): void
    {
        $this->assertRefused(fn () => $this->advising()->adviseWaiting(10, 10));
    }

    #[AppArea('adminhtml')]
    public function testAnAdminProcessThatEmulatesTheStorefrontIsRefusedForThatTime(): void
    {
        $state = Bootstrap::getObjectManager()->get(State::class);
        self::assertInstanceOf(State::class, $state);

        $this->assertRefused(
            fn () => $state->emulateAreaCode(Area::AREA_FRONTEND, fn () => $this->advising()->adviseOne(-1))
        );

        self::assertSame(Area::AREA_ADMINHTML, $state->getAreaCode());
        self::assertSame('done', $this->advising()->adviseOne(-1)->getStoppedBy());
    }

    #[AppArea('adminhtml')]
    public function testEachWebApiAreaIsRefusedWhileTheProcessIsInIt(): void
    {
        $state = Bootstrap::getObjectManager()->get(State::class);
        self::assertInstanceOf(State::class, $state);

        foreach ([Area::AREA_WEBAPI_REST, Area::AREA_WEBAPI_SOAP, Area::AREA_GRAPHQL] as $area) {
            $this->assertRefused(
                fn () => $state->emulateAreaCode($area, fn () => $this->advising()->adviseOne(-1)),
                $area
            );
        }
    }

    /**
     * @param \Closure(): mixed $run
     */
    private function assertRefused(\Closure $run, string $area = Area::AREA_FRONTEND): void
    {
        try {
            $run();
            self::fail('The run was not refused in the "' . $area . '" area.');
        } catch (\LogicException $e) {
            self::assertStringContainsString($area, $e->getMessage());
        }

        $locks = Bootstrap::getObjectManager()->get(LockManagerInterface::class);
        self::assertInstanceOf(LockManagerInterface::class, $locks);
        self::assertFalse($locks->isLocked(AdvisingRunLock::NAME));
    }

    private function advising(): ObservationAdvisingInterface
    {
        $advising = Bootstrap::getObjectManager()->get(ObservationAdvisingInterface::class);
        self::assertInstanceOf(ObservationAdvisingInterface::class, $advising);

        return $advising;
    }
}
