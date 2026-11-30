<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\SuggestionReviewInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\DecidingTableRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\SuggestionTableRows;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A person's acts on suggestions are refused in a storefront or web API request, as the application state reports
 * the area, and write nothing
 *
 * The observation the acts are tried on is the test's own, removed afterwards whatever happens.
 */
#[DbIsolation(false)]
class SuggestionReviewAreaTest extends TestCase
{
    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $observations;

    /**
     * @var DecidingTableRows
     */
    private DecidingTableRows $rows;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $observations = $objectManager->get(ObservationTableRows::class);
        $rows = $objectManager->get(DecidingTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $observations);
        self::assertInstanceOf(DecidingTableRows::class, $rows);
        $this->observations = $observations;
        $this->rows = $rows;
        $this->observations->removeTestRows();
    }

    protected function tearDown(): void
    {
        SuggestionTableRows::inEveryCase([
            fn () => $this->observations->removeTestRows(),
            fn () => $this->rows->removeTrackersStartingWith(ObservationTableRows::PREFIX),
        ]);
    }

    #[AppArea('frontend')]
    public function testEveryActIsRefusedOnTheStorefrontAndWritesNothing(): void
    {
        $id = $this->observations->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'storefront');
        $before = $this->rows->observation($id);

        $this->assertEveryActRefused($id, Area::AREA_FRONTEND);

        self::assertSame($before, $this->rows->observation($id));
        self::assertSame(0, $this->rows->cookieTrackers(ObservationTableRows::PREFIX . 'storefront'));
    }

    #[AppArea('adminhtml')]
    public function testEveryActIsRefusedWhileTheProcessIsInAWebApiArea(): void
    {
        $id = $this->observations->insert(StorageKind::Cookie, ObservationTableRows::PREFIX . 'webapi');
        $state = Bootstrap::getObjectManager()->get(State::class);
        self::assertInstanceOf(State::class, $state);

        foreach ([Area::AREA_WEBAPI_REST, Area::AREA_WEBAPI_SOAP, Area::AREA_GRAPHQL] as $area) {
            $state->emulateAreaCode($area, fn () => $this->assertEveryActRefused($id, $area));
        }

        self::assertSame('waiting', ($this->rows->observation($id) ?? [])['status'] ?? null);
    }

    /**
     * @param int $observationId
     * @param string $area
     * @return void
     */
    private function assertEveryActRefused(int $observationId, string $area): void
    {
        $review = Bootstrap::getObjectManager()->get(SuggestionReviewInterface::class);
        self::assertInstanceOf(SuggestionReviewInterface::class, $review);
        $acts = [
            'accept' => fn () => $review->accept($observationId, 'catalog'),
            'undo' => fn () => $review->undo(1),
            'explain' => fn () => $review->explain($observationId),
        ];

        foreach ($acts as $name => $act) {
            try {
                $act();
                self::fail('The ' . $name . ' was not refused in the "' . $area . '" area.');
            } catch (\LogicException $e) {
                self::assertStringContainsString($area, $e->getMessage());
            }
        }
    }
}
