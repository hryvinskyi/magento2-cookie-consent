<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\AdviceFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Api\ObservationContextInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingReportFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisorPoolInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\CatalogueAdvisor;
use Hryvinskyi\CookieConsent\Model\Suggestion\DueObservationsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionStoreInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Every port of the suggestions resolves through the real container, the factories build checked values, and the
 * pool holds the catalogue first
 */
class SuggestionWiringTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testEveryPortResolves(): void
    {
        foreach ([
            ObservationAdvisingInterface::class,
            ObservationContextInterface::class,
            SuggestionRepositoryInterface::class,
            SuggestionFactoryInterface::class,
            AdviceFactoryInterface::class,
            AdvisingReportFactoryInterface::class,
            SuggestionStoreInterface::class,
            DueObservationsInterface::class,
            AdvisorPoolInterface::class,
            SuggestionSettingsInterface::class,
        ] as $port) {
            self::assertInstanceOf($port, $this->objectManager->get($port), $port);
        }
    }

    public function testThePoolHoldsTheCatalogueFirstWithoutALimit(): void
    {
        $pool = $this->objectManager->get(AdvisorPoolInterface::class);
        self::assertInstanceOf(AdvisorPoolInterface::class, $pool);

        $advisors = $pool->advisors();

        self::assertSame('catalog', array_key_first($advisors));
        self::assertInstanceOf(CatalogueAdvisor::class, $advisors['catalog']);
        self::assertSame(0, $pool->maxAttempts()['catalog']);
    }

    public function testTheFactoriesBuildCheckedValuesThroughTheContainer(): void
    {
        $suggestions = $this->objectManager->get(SuggestionFactoryInterface::class);
        $advice = $this->objectManager->get(AdviceFactoryInterface::class);
        self::assertInstanceOf(SuggestionFactoryInterface::class, $suggestions);
        self::assertInstanceOf(AdviceFactoryInterface::class, $advice);
        $observation = $this->observation();

        $suggestion = $suggestions->create($observation, 'model', 'statistics', '_cc_wired_*', 0.5, true);

        self::assertSame(-1, $suggestion->getObservationId());
        self::assertSame(AdviceOutcome::Suggested, $advice->suggested($suggestion)->getOutcome());
        self::assertNull($advice->nothing()->getSuggestion());
        self::assertSame(AdviceOutcome::Unavailable, $advice->unavailable()->getOutcome());
    }

    public function testTheSettingsReadTheirDefaults(): void
    {
        $settings = $this->objectManager->get(SuggestionSettingsInterface::class);
        self::assertInstanceOf(SuggestionSettingsInterface::class, $settings);

        self::assertSame(50, $settings->getRunLimit());
        self::assertSame(50, $settings->getRunSeconds());
    }

    private function observation(): ObservationInterface
    {
        $factory = $this->objectManager->get(ObservationInterfaceFactory::class);
        self::assertInstanceOf(ObservationInterfaceFactory::class, $factory);

        return $factory->create([
            'id' => -1,
            'storageKind' => StorageKind::Cookie,
            'name' => '_cc_wired_1',
            'status' => ObservationStatus::Waiting,
            'evidence' => Evidence::Browser,
            'daysSeen' => 1,
            'firstSeenOn' => '2026-11-14',
            'lastSeenOn' => '2026-11-14',
        ]);
    }
}
