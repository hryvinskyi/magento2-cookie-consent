<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Factory;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Factory\TrackerFactoryAdapter;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\GeneratedFactoryStandIn;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerInterfaceFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * Each of the three ways a tracker comes to exist fixes its origin, confidence, reviewed and required flags, and
 * puts what it is told about purpose and retention where that way keeps it
 */
class TrackerFactoryAdapterTest extends TestCase
{
    /**
     * @var TrackerInterfaceFactoryFake
     */
    private TrackerInterfaceFactoryFake $generated;

    protected function setUp(): void
    {
        GeneratedFactoryStandIn::standInForTrackerFactory();
        $this->generated = new TrackerInterfaceFactoryFake();
    }

    public function testATrackerAPersonTypedIsManualReviewedAndWordedByItsDefaultText(): void
    {
        $tracker = $this->adapter()->manual(
            '_own*',
            StorageKind::LocalStorage,
            'preferences',
            ' Shop ',
            ' https://shop.example/privacy ',
            ' Remembers the layout ',
            '1 year'
        );

        self::assertSame('_own*', $tracker->getPattern());
        self::assertSame(StorageKind::LocalStorage, $tracker->getStorageKind());
        self::assertSame('preferences', $tracker->getCategoryCode());
        self::assertSame(TrackerInterface::ORIGIN_MANUAL, $tracker->getOrigin());
        self::assertNull($tracker->getConfidence());
        self::assertTrue($tracker->isReviewed());
        self::assertFalse($tracker->isRequired());
        self::assertSame('', $tracker->getPurposePhrase());
        self::assertSame('', $tracker->getRetentionPhrase());
        self::assertSame([0], array_keys($tracker->getTexts()));
        $text = $tracker->getText(0);
        self::assertNotNull($text);
        self::assertSame(' Remembers the layout ', $text->getPurpose(), 'The tracker itself trims a text.');
        self::assertSame('1 year', $text->getRetention());
        self::assertSame(' Shop ', $tracker->getProvider(), 'The tracker itself trims the provider.');
        self::assertSame(' https://shop.example/privacy ', $tracker->getProviderUrl());
    }

    public function testATrackerAPersonTypedWithoutPurposeOrRetentionHasNoText(): void
    {
        $tracker = $this->adapter()->manual('_own', StorageKind::Cookie, 'statistics');

        self::assertSame([], $tracker->getTexts());
        self::assertSame('', $tracker->getProvider());
        self::assertSame('', $tracker->getProviderUrl());
    }

    public function testATrackerFromACatalogueIsWordedByItsPhrasesAndHasNoText(): void
    {
        $tracker = $this->adapter()->known(
            'form_key',
            StorageKind::Cookie,
            'necessary',
            'Platform',
            'https://platform.example/privacy',
            'Protects forms against cross-site requests',
            'Session',
            true
        );

        self::assertSame(TrackerInterface::ORIGIN_CATALOG, $tracker->getOrigin());
        self::assertNull($tracker->getConfidence());
        self::assertTrue($tracker->isReviewed(), 'A person took it.');
        self::assertTrue($tracker->isRequired());
        self::assertSame('Protects forms against cross-site requests', $tracker->getPurposePhrase());
        self::assertSame('Session', $tracker->getRetentionPhrase());
        self::assertSame([], $tracker->getTexts());
        self::assertSame('Platform', $tracker->getProvider());
        self::assertSame('https://platform.example/privacy', $tracker->getProviderUrl());
    }

    public function testATrackerFromACatalogueDeclaredForAPersonIsNotReviewed(): void
    {
        $tracker = $this->adapter()
            ->known('_ga', StorageKind::Cookie, 'statistics', '', '', 'Counts', '2 years', false, false);

        self::assertFalse($tracker->isReviewed());
        self::assertFalse($tracker->isRequired());
        self::assertSame(TrackerInterface::ORIGIN_CATALOG, $tracker->getOrigin());
    }

    public function testAnAdvisorsProposalKeepsTheAdvisorAndItsConfidenceAndIsWordedByItsDefaultText(): void
    {
        $tracker = $this->adapter()->proposed(
            '_xyz',
            StorageKind::SessionStorage,
            'marketing',
            'Ads',
            'https://ads.example/privacy',
            'Measures campaigns',
            '30 days',
            'model_advisor',
            0.875,
            false
        );

        self::assertSame('model_advisor', $tracker->getOrigin());
        self::assertSame(0.875, $tracker->getConfidence());
        self::assertFalse($tracker->isReviewed());
        self::assertFalse($tracker->isRequired());
        self::assertSame('', $tracker->getPurposePhrase());
        self::assertSame('', $tracker->getRetentionPhrase());
        $text = $tracker->getText(0);
        self::assertNotNull($text);
        self::assertSame('Measures campaigns', $text->getPurpose());
        self::assertSame('30 days', $text->getRetention());
    }

    public function testAnAcceptedProposalIsReviewed(): void
    {
        $tracker = $this->adapter()
            ->proposed('_xyz', StorageKind::Cookie, 'marketing', '', '', '', '', 'advisor', 0.5, true);

        self::assertTrue($tracker->isReviewed());
        self::assertSame([], $tracker->getTexts());
    }

    public function testATrackerAPersonTypedForAnObservedNameIsManualReviewedAndOfTheObservedSource(): void
    {
        $tracker = $this->adapter()->observed(
            '_clsk',
            StorageKind::Cookie,
            'statistics',
            'Analytics',
            'https://analytics.example/privacy',
            'Joins page views',
            '1 day'
        );

        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $tracker->getSource());
        self::assertSame(TrackerInterface::ORIGIN_MANUAL, $tracker->getOrigin());
        self::assertNull($tracker->getConfidence());
        self::assertTrue($tracker->isReviewed());
        self::assertFalse($tracker->isRequired());
        self::assertSame('Analytics', $tracker->getProvider());
        $text = $tracker->getText(0);
        self::assertNotNull($text);
        self::assertSame('Joins page views', $text->getPurpose());
        self::assertSame('1 day', $text->getRetention());
    }

    public function testEachWayFixesTheSourceItsTrackerReachedTheDeclarationBy(): void
    {
        $adapter = $this->adapter();

        self::assertSame(
            TrackerInterface::SOURCE_HAND,
            $adapter->manual('_a', StorageKind::Cookie, 'statistics')->getSource()
        );
        self::assertSame(
            TrackerInterface::SOURCE_OBSERVED,
            $adapter->observed('_a', StorageKind::Cookie, 'statistics')->getSource()
        );
        self::assertSame(
            TrackerInterface::SOURCE_KNOWN,
            $adapter->known('_b', StorageKind::Cookie, 'statistics', '', '', '', '', false)->getSource()
        );
        self::assertSame(
            TrackerInterface::SOURCE_KNOWN,
            $adapter->known('_b', StorageKind::Cookie, 'necessary', '', '', '', '', true, false)->getSource(),
            'A required tracker is built in by its flag, not by its source.'
        );
        self::assertSame(
            TrackerInterface::SOURCE_OBSERVED,
            $adapter->proposed('_c', StorageKind::Cookie, 'statistics', '', '', '', '', 'advisor', 0.5, false)
                ->getSource(),
            'An automatic declaration is observed.'
        );
        self::assertSame(
            TrackerInterface::SOURCE_OBSERVED,
            $adapter->proposed('_c', StorageKind::Cookie, 'statistics', '', '', '', '', 'advisor', 0.5, true)
                ->getSource(),
            'An accepted proposal is observed.'
        );
    }

    public function testEachWayHandsTheGeneratedFactoryTheRowDataOnly(): void
    {
        $adapter = $this->adapter();
        $adapter->manual('_a', StorageKind::Cookie, 'statistics');
        $adapter->known('_b', StorageKind::Cookie, 'statistics', '', '', '', '', false);
        $adapter->proposed('_c', StorageKind::Cookie, 'statistics', '', '', '', '', 'advisor', 0.5, false);
        $adapter->observed('_d', StorageKind::Cookie, 'statistics');

        self::assertCount(4, $this->generated->created);
        foreach ($this->generated->created as $arguments) {
            self::assertSame(['data'], array_keys($arguments));
        }
    }

    private function adapter(): TrackerFactoryAdapter
    {
        return new TrackerFactoryAdapter($this->generated);
    }
}
