<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\CatalogTrackerRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\InstalledCatalogues;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The installed platform trackers are locked where the platform depends on them, and they are what a matcher is
 * built from
 */
#[DbIsolation(true)]
class RequiredPlatformTrackerTest extends TestCase
{
    protected function setUp(): void
    {
        $this->get(InstalledCatalogues::class)->assertInstalled();
    }

    public function testARequiredPlatformTrackerIsNeverDeleted(): void
    {
        $formKey = $this->formKey();
        $id = $formKey->getId();
        self::assertNotNull($id);
        $before = $this->get(CatalogTrackerRows::class)->row('cookie', 'form_key');

        try {
            $this->get(TrackerRepositoryInterface::class)->deleteById($id);
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::RequiredLocked, $e->getReason());
            self::assertSame($before, $this->get(CatalogTrackerRows::class)->row('cookie', 'form_key'));

            return;
        }

        self::fail('A required tracker was deleted.');
    }

    public function testARequiredPlatformTrackerIsNeverMovedOutOfTheEssentialCategory(): void
    {
        $before = $this->get(CatalogTrackerRows::class)->row('cookie', 'form_key');

        try {
            $this->get(TrackerRepositoryInterface::class)->save($this->formKey()->setCategoryCode('preferences'));
        } catch (TrackerRuleException $e) {
            self::assertSame(TrackerRuleReason::RequiredLocked, $e->getReason());
            self::assertSame($before, $this->get(CatalogTrackerRows::class)->row('cookie', 'form_key'));

            return;
        }

        self::fail('A required tracker left the essential category.');
    }

    public function testAMatcherBuiltFromTheStoredTrackersResolvesTheSeededOnes(): void
    {
        $matcher = $this->get(TrackerMatcherFactoryInterface::class)->create(
            $this->get(DeclaredTrackersInterface::class)->all()
        );

        $formKey = $matcher->match('form_key', StorageKind::Cookie);
        self::assertNotNull($formKey);
        self::assertSame('necessary', $formKey->getCategoryCode());
        self::assertTrue($formKey->isRequired());

        $viewed = $matcher->match('recently_viewed_product', StorageKind::LocalStorage);
        self::assertNotNull($viewed);
        self::assertSame('preferences', $viewed->getCategoryCode());
    }

    private function formKey(): TrackerInterface
    {
        $tracker = $this->get(TrackerRepositoryInterface::class)->find(StorageKind::Cookie, 'form_key');
        self::assertNotNull($tracker, 'The installation declares the form key.');
        self::assertTrue($tracker->isRequired());

        return $tracker;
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
