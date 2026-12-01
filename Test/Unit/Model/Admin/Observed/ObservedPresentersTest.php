<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed;

use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\DeclareOutcomePresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservationRowPresenter;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DeclareOutcome;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRow;
use Hryvinskyi\CookieConsent\Model\Observation\Observation;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use PHPUnit\Framework\TestCase;

/**
 * The rows and outcomes the Observed page reads are the contract the island's tests are written against: a waiting
 * name whose share is a share of visits, a declared one whose share is a share of reports, a declaration that held
 * the host back, and one the tracker's rules refused
 */
class ObservedPresentersTest extends TestCase
{
    public function testAWaitingNameSharedOverVisitsIsTheContractsRow(): void
    {
        self::assertSame(
            ObservedFixture::at('row'),
            (new ObservationRowPresenter(new StoreProviderFake()))->row(ObservedFixture::waitingRow())
        );
    }

    public function testADeclaredNameSharedOverReportsIsTheContractsDeclaredRow(): void
    {
        self::assertSame(
            ObservedFixture::at('declaredRow'),
            (new ObservationRowPresenter(new StoreProviderFake()))->row(ObservedFixture::declaredRow())
        );
    }

    public function testAReviewedTrackerIsNotAutomatic(): void
    {
        $row = new ObservationListRow(
            observation: $this->observation(ObservationStatus::Declared, 7),
            trackerPattern: '_exb_*',
            trackerCategoryCode: 'marketing',
            trackerProvider: 'Example Ads',
            trackerReviewed: true
        );

        $tracker = (new ObservationRowPresenter(new StoreProviderFake()))->row($row)['tracker'];

        self::assertSame(
            ['id' => 7, 'pattern' => '_exb_*', 'category' => 'marketing', 'provider' => 'Example Ads',
                'automatic' => false],
            $tracker
        );
    }

    public function testTheStoreAsProviderIsShownByTheNameTheStoreGoesBy(): void
    {
        $suggestion = $this->createStub(SuggestionInterface::class);
        $suggestion->method('getProvider')->willReturn(TrackerInterface::PROVIDER_STORE);
        $row = new ObservationListRow(
            observation: $this->observation(ObservationStatus::Declared, 7),
            trackerPattern: 'form_key',
            trackerCategoryCode: 'necessary',
            trackerProvider: TrackerInterface::PROVIDER_STORE,
            catalogueSuggestion: $suggestion
        );

        $presented = (new ObservationRowPresenter(new StoreProviderFake([0 => 'Northwind'])))->row($row);

        self::assertSame('Northwind', $presented['tracker']['provider'] ?? null);
        self::assertSame('Northwind', $presented['suggestion']['provider'] ?? null);
    }

    public function testADeclaredNameWhoseTrackerIsGoneNamesNoTracker(): void
    {
        $row = new ObservationListRow(observation: $this->observation(ObservationStatus::Declared, null));

        self::assertNull((new ObservationRowPresenter(new StoreProviderFake()))->row($row)['tracker']);
    }

    public function testAnIgnoredNameNamesNoTrackerEvenWithAnId(): void
    {
        $row = new ObservationListRow(observation: $this->observation(ObservationStatus::Ignored, 7), decidedBy: 'ada');

        $presented = (new ObservationRowPresenter(new StoreProviderFake()))->row($row);

        self::assertNull($presented['tracker']);
        self::assertSame('ada', $presented['decidedBy']);
        self::assertSame('ignored', $presented['status']);
    }

    public function testADeclarationThatHeldTheHostBackIsTheContractsOutcome(): void
    {
        self::assertSame(
            ObservedFixture::at('outcome'),
            (new DeclareOutcomePresenter())->outcome(ObservedFixture::declaredOutcome())
        );
    }

    public function testADeclarationTheTrackersRulesRefusedIsTheContractsRefusedOutcome(): void
    {
        self::assertSame(
            ObservedFixture::at('refusedOutcome'),
            (new DeclareOutcomePresenter())->outcome(ObservedFixture::refusedOutcome())
        );
    }

    public function testAnExistingRuleThatIsOffIsNamedInactive(): void
    {
        $outcome = new DeclareOutcome(
            DeclareResult::Declared,
            11,
            '_exa_uid_3912',
            '',
            '_exa_uid_*',
            'statistics',
            HoldBackResult::Existing,
            'static.analytics.example',
            '',
            'marketing',
            false,
            31,
            4
        );

        $presented = (new DeclareOutcomePresenter())->outcome($outcome);

        self::assertSame('existing', $presented['holdBack']);
        self::assertSame(
            ['id' => 4, 'host' => 'static.analytics.example', 'label' => '', 'category' => 'marketing',
                'active' => false],
            $presented['rule']
        );
    }

    public function testARefusalOfTheRuleKeepsItsReasonAsTheDetail(): void
    {
        $outcome = new DeclareOutcome(
            DeclareResult::RuleRefused,
            11,
            '_exa_uid_3912',
            'host_invalid',
            '',
            '',
            HoldBackResult::None,
            '',
            '',
            '',
            false
        );

        $presented = (new DeclareOutcomePresenter())->outcome($outcome);

        self::assertSame('rule_refused', $presented['result']);
        self::assertSame('host_invalid', $presented['detail']);
        self::assertFalse($presented['declared']);
        self::assertNull($presented['rule']);
    }

    private function observation(ObservationStatus $status, ?int $trackerId): Observation
    {
        return new Observation(
            21,
            StorageKind::LocalStorage,
            '_exb_click',
            $status,
            Evidence::Server,
            1,
            '2026-11-14',
            '2026-11-14',
            '',
            '',
            $trackerId
        );
    }
}
