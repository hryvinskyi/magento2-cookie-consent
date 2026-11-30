<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\CategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The trackers' item of the category usage pool, as the container wires it: a category a tracker names cannot be
 * deleted through the category repository, and can once the tracker is gone
 */
#[DbIsolation(true)]
class TrackerCategoryUsageTest extends TestCase
{
    public function testACategoryWithATrackerIsInUseUntilTheTrackerIsDeleted(): void
    {
        $categories = $this->get(CategoryRepositoryInterface::class);
        $trackers = $this->get(TrackerRepositoryInterface::class);
        $categories->save($this->get(CategoryFactoryInterface::class)->create('cc_test_own', 'Own', 'Description'));
        $tracker = $trackers->save(
            $this->get(TrackerFactoryInterface::class)->manual('_cc_test_usage', StorageKind::Cookie, 'cc_test_own')
        );
        $id = $tracker->getId();
        self::assertNotNull($id);

        try {
            $categories->deleteByCode('cc_test_own');
            self::fail('A category a tracker names was deleted.');
        } catch (CategoryRuleException $exception) {
            self::assertSame(CategoryRuleReason::InUse, $exception->getReason());
        }
        self::assertSame('cc_test_own', $categories->getByCode('cc_test_own')->getCode());

        $trackers->deleteById($id);
        $categories->deleteByCode('cc_test_own');

        $this->expectException(NoSuchEntityException::class);
        $categories->getByCode('cc_test_own');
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
