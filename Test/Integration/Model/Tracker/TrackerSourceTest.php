<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Each factory method stores the source its way of coming to exist fixes, and no later save rewrites it
 */
#[DbIsolation(true)]
class TrackerSourceTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testEachFactoryMethodStoresItsSource(): void
    {
        $factory = $this->factory();

        self::assertSame(
            TrackerInterface::SOURCE_HAND,
            $this->saved($factory->manual('_cc_src_manual', StorageKind::Cookie, 'statistics'))->getSource()
        );
        self::assertSame(
            TrackerInterface::SOURCE_OBSERVED,
            $this->saved($factory->observed('_cc_src_observed', StorageKind::Cookie, 'statistics'))->getSource()
        );
        self::assertSame(
            TrackerInterface::SOURCE_KNOWN,
            $this->saved(
                $factory->known('_cc_src_known', StorageKind::Cookie, 'statistics', '', '', 'Counts', '1 year', false)
            )->getSource()
        );
        self::assertSame(
            TrackerInterface::SOURCE_OBSERVED,
            $this->saved(
                $factory->proposed(
                    '_cc_src_proposed',
                    StorageKind::LocalStorage,
                    'marketing',
                    '',
                    '',
                    'Measures campaigns',
                    '',
                    'model_advisor',
                    0.75,
                    false
                )
            )->getSource()
        );
    }

    public function testASaveNeverRewritesTheSource(): void
    {
        $stored = $this->saved($this->factory()->manual('_cc_src_fixed', StorageKind::Cookie, 'statistics'));
        self::assertInstanceOf(AbstractModel::class, $stored);
        $stored->setData(Tracker::SOURCE, TrackerInterface::SOURCE_KNOWN);
        $stored->setText(0, 'Counts visits', '');

        $again = $this->saved($stored);

        self::assertSame(TrackerInterface::SOURCE_HAND, $again->getSource());
        self::assertSame('Counts visits', $again->getText(0)?->getPurpose(), 'The rest of the save is written.');
    }

    private function saved(TrackerInterface $tracker): TrackerInterface
    {
        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);
        $id = $repository->save($tracker)->getId();
        self::assertNotNull($id);

        return $repository->getById($id);
    }

    private function factory(): TrackerFactoryInterface
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);

        return $factory;
    }
}
