<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackers;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSources;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnTrackers;
use Hryvinskyi\CookieConsent\Model\Catalog\PlatformTrackers;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\CatalogTrackerRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\ContributedTrackerSource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\InstalledCatalogues;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Adding known trackers through the real container and database: a contributed catalogue's entries are offered,
 * declared as reviewed catalogue trackers, skipped as taken the second time, and an entry whose category does not
 * exist is skipped with that reason while the others are declared
 */
#[DbIsolation(true)]
class KnownTrackersTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $installed = $this->objectManager->get(InstalledCatalogues::class);
        self::assertInstanceOf(InstalledCatalogues::class, $installed);
        $installed->assertInstalled();
    }

    public function testTheContainersUseCaseIsTheModulesOwn(): void
    {
        self::assertInstanceOf(KnownTrackers::class, $this->objectManager->get(KnownTrackersInterface::class));
    }

    public function testAContributedCataloguesEntriesAreOfferedInItsOrder(): void
    {
        self::assertSame(
            ['_cc_test_known_*', '_cc_test_known_store', '_cc_test_known_orphan'],
            $this->patterns($this->contributed($this->useCase()->undeclared()))
        );
    }

    public function testDeclaringMakesThemReviewedCatalogueTrackersAndSkipsTheOneWithoutACategory(): void
    {
        $useCase = $this->useCase();
        [$wildcard, $stored, $orphan] = $this->contributed($useCase->undeclared());

        $result = $useCase->declare([$wildcard, $stored, $orphan]);

        self::assertSame([$wildcard, $stored], $result->getDeclared());
        self::assertSame([$orphan], $result->getSkipped());
        self::assertSame(TrackerRuleReason::CategoryUnknown, $result->getReason($orphan));

        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);
        $tracker = $repository->find($wildcard->getStorageKind(), $wildcard->getPattern());
        self::assertNotNull($tracker);
        self::assertSame('statistics', $tracker->getCategoryCode());
        self::assertSame('Test vendor', $tracker->getProvider());
        self::assertSame('https://vendor.example/privacy', $tracker->getProviderUrl());
        self::assertSame(TrackerInterface::ORIGIN_CATALOG, $tracker->getOrigin());
        self::assertTrue($tracker->isReviewed());
        self::assertFalse($tracker->isRequired());
        self::assertNull($tracker->getConfidence());
        self::assertSame('Counts visits.', $tracker->getPurposePhrase());
        self::assertSame('1 year', $tracker->getRetentionPhrase());
        self::assertSame([], $tracker->getTexts());
        $rows = $this->objectManager->get(CatalogTrackerRows::class);
        self::assertInstanceOf(CatalogTrackerRows::class, $rows);
        self::assertNull($rows->row('cookie', '_cc_test_known_orphan'), 'The refused entry wrote nothing.');

        self::assertSame(['_cc_test_known_orphan'], $this->patterns($this->contributed($useCase->undeclared())));
    }

    public function testASecondDeclarationSkipsWhatIsTakenAlready(): void
    {
        $useCase = $this->useCase();
        [$wildcard, $stored] = $this->contributed($useCase->undeclared());
        $useCase->declare([$wildcard, $stored]);

        $again = $useCase->declare([$wildcard, $stored]);

        self::assertSame([], $again->getDeclared());
        self::assertSame([$wildcard, $stored], $again->getSkipped());
        self::assertSame(TrackerRuleReason::PatternTaken, $again->getReason($wildcard));
        self::assertSame(TrackerRuleReason::PatternTaken, $again->getReason($stored));
    }

    /**
     * The use case over a pool of the module's two catalogues, which the installation declared, and the
     * contributed one
     */
    private function useCase(): KnownTrackersInterface
    {
        $sources = $this->objectManager->create(KnownTrackerSources::class, [
            'sources' => [
                'magento' => $this->objectManager->get(PlatformTrackers::class),
                'consent' => $this->objectManager->get(OwnTrackers::class),
                ContributedTrackerSource::CODE => $this->objectManager->get(ContributedTrackerSource::class),
            ],
        ]);
        $useCase = $this->objectManager->create(KnownTrackers::class, ['sources' => $sources]);
        self::assertInstanceOf(KnownTrackersInterface::class, $useCase);

        return $useCase;
    }

    /**
     * The test catalogue's entries among what is offered, in the order offered: whatever else the pool holds is
     * left out
     *
     * @param list<KnownTrackerInterface> $offered
     * @return list<KnownTrackerInterface>
     */
    private function contributed(array $offered): array
    {
        return array_values(array_filter(
            $offered,
            static fn (KnownTrackerInterface $entry): bool => str_starts_with($entry->getPattern(), '_cc_test_known_')
        ));
    }

    /**
     * @param list<KnownTrackerInterface> $entries
     * @return list<string>
     */
    private function patterns(array $entries): array
    {
        return array_map(static fn (KnownTrackerInterface $entry): string => $entry->getPattern(), $entries);
    }
}
