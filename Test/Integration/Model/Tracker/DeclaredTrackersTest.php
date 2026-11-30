<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture\TrackerTableRows;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Every stored tracker is read for a matcher in one query, without texts, and a matcher built from them resolves a
 * name through the real container
 */
#[DbIsolation(true)]
class DeclaredTrackersTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->profiler()->setEnabled(false);
    }

    public function testEveryTrackerIsReadInOneQueryHoweverManyExist(): void
    {
        $factory = $this->get(TrackerFactoryInterface::class);
        $repository = $this->get(TrackerRepositoryInterface::class);
        for ($index = 0; $index < 5; $index++) {
            $repository->save(
                $factory->manual('_cc_test_' . $index, StorageKind::Cookie, 'statistics', '', '', 'Purpose', '1 day')
                    ->setText(1, 'Store purpose', '')
            );
        }

        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        $declared = $this->get(DeclaredTrackersInterface::class)->all();
        $profiler->setEnabled(false);

        self::assertSame(1, (int) $profiler->getTotalNumQueries());
        self::assertCount($this->get(TrackerTableRows::class)->trackers(), $declared);
        $patterns = array_map(
            static fn (DeclaredTrackerInterface $tracker): string => $tracker->getPattern()->getValue(),
            $declared
        );
        for ($index = 0; $index < 5; $index++) {
            self::assertContains('_cc_test_' . $index, $patterns);
        }
    }

    public function testAMatcherBuiltFromThemResolvesAName(): void
    {
        $factory = $this->get(TrackerFactoryInterface::class);
        $repository = $this->get(TrackerRepositoryInterface::class);
        $repository->save($factory->manual('_cc_test_*', StorageKind::Cookie, 'statistics'));
        $repository->save($factory->manual('_cc_test_ads_*', StorageKind::Cookie, 'marketing'));
        $repository->save(
            $factory->known('_cc_test_session', StorageKind::Cookie, 'necessary', '', '', 'Session', 'Session', true)
        );

        $matcher = $this->get(TrackerMatcherFactoryInterface::class)->create(
            $this->get(DeclaredTrackersInterface::class)->all()
        );

        $ads = $matcher->match('_cc_test_ads_1', StorageKind::Cookie);
        $other = $matcher->match('_cc_test_x', StorageKind::Cookie);
        $session = $matcher->match('_cc_test_session', StorageKind::Cookie);
        self::assertSame('marketing', $ads?->getCategoryCode());
        self::assertSame('statistics', $other?->getCategoryCode());
        self::assertNotNull($session);
        self::assertSame('necessary', $session->getCategoryCode());
        self::assertTrue($session->isRequired());
        self::assertNull($matcher->match('_cc_test_ads_1', StorageKind::LocalStorage));
    }

    private function profiler(): \Zend_Db_Profiler
    {
        $connection = $this->get(TrackerTableRows::class)->connection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);

        return $connection->getProfiler();
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
