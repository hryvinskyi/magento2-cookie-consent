<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\ObservationContextInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture\SuggestionTableRows;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Similar trackers come from the real tracker table: same storage kind, longest shared beginning first, the
 * prefix's `_` taken literally, a pattern's case kept
 *
 * Every tracker the test stores is rolled back with the test's transaction.
 */
#[DbIsolation(true)]
class ObservationContextTest extends TestCase
{
    private const P = SuggestionTableRows::TRACKER_PREFIX;

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var SuggestionTableRows
     */
    private SuggestionTableRows $rows;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $rows = $this->objectManager->get(SuggestionTableRows::class);
        self::assertInstanceOf(SuggestionTableRows::class, $rows);
        $this->rows = $rows;
    }

    public function testTrackersOfTheKindThatStartLikeTheNameComeLongestFirst(): void
    {
        foreach (['abc_*', 'abc_de', 'ab', 'abcx', 'ABC_de', 'abc_de%'] as $suffix) {
            $this->rows->insertTracker('cookie', self::P . $suffix);
        }
        $this->rows->insertTracker('local_storage', self::P . 'abc_def');

        $similar = $this->context()->similarTrackers($this->observation(self::P . 'abc_def'), 10);
        $patterns = array_values(array_filter(
            array_map(static fn (TrackerInterface $tracker): string => $tracker->getPattern(), $similar),
            static fn (string $pattern): bool => str_starts_with($pattern, self::P)
        ));

        self::assertSame(
            [
                self::P . 'abc_de',
                self::P . 'abc_de%',
                self::P . 'abc_*',
                self::P . 'abcx',
                self::P . 'ab',
                self::P . 'ABC_de',
            ],
            $patterns
        );
        foreach ($similar as $tracker) {
            self::assertSame(StorageKind::Cookie, $tracker->getStorageKind());
            self::assertSame([], $tracker->getTexts());
        }
    }

    public function testAPrefixIsTakenLiterally(): void
    {
        $this->rows->insertTracker('cookie', '_cxsug_literal');

        $similar = $this->context()->similarTrackers($this->observation('_c_sug_literal'), 10);

        foreach ($similar as $tracker) {
            self::assertNotSame('_cxsug_literal', $tracker->getPattern());
        }
    }

    private function context(): ObservationContextInterface
    {
        $context = $this->objectManager->get(ObservationContextInterface::class);
        self::assertInstanceOf(ObservationContextInterface::class, $context);

        return $context;
    }

    private function observation(string $name): ObservationInterface
    {
        $factory = $this->objectManager->get(ObservationInterfaceFactory::class);
        self::assertInstanceOf(ObservationInterfaceFactory::class, $factory);

        return $factory->create([
            'id' => -1,
            'storageKind' => StorageKind::Cookie,
            'name' => $name,
            'status' => ObservationStatus::Waiting,
            'evidence' => Evidence::Browser,
            'daysSeen' => 1,
            'firstSeenOn' => '2026-11-14',
            'lastSeenOn' => '2026-11-14',
        ]);
    }
}
