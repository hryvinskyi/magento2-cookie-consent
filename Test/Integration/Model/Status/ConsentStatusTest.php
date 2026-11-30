<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Status;

use Hryvinskyi\CookieConsent\Api\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface as ConsentStatusDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\RevisionDateInterface;
use Hryvinskyi\CookieConsent\Api\SetupProgressInterface;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Hryvinskyi\CookieConsent\Model\Status\ConsentStatusReader;
use Hryvinskyi\CookieConsent\Model\Status\DateWordingInterface;
use Hryvinskyi\CookieConsent\Model\Status\Fact\RevisionFact;
use Hryvinskyi\CookieConsent\Model\Status\SetupProgress;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMoments;
use Magento\Config\Model\Config;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The status through the real container: before setup, after setup with the banner off, and live, with the moments
 * the banner's switch records when the configuration's save model saves it — at the default scope, a website or a
 * store view — and the revision fact's date
 *
 * Every moment the status reads is cleared first, and the switch is stored off at the default scope and given no
 * value of its own on the default website or store view. Rows and moments are written inside the test's isolating
 * transaction, which takes them back; the switch's rows are deleted again and the configuration reloaded after every
 * test, so no later test reads them.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ConsentStatusTest extends TestCase
{
    private const SECTION = 'hryvinskyi_cookie_consent';
    private const STORE = 1;
    private const WEBSITE = 1;

    protected function setUp(): void
    {
        $milestones = self::service(MilestonesInterface::class);
        foreach ([
            SetupProgress::FINISHED,
            SwitchOnMoments::FIRST,
            'banner_on_default',
            'banner_on_website_' . self::WEBSITE,
            'banner_on_store_' . self::STORE,
        ] as $code) {
            $milestones->clear($code);
        }
        $writer = self::service(WriterInterface::class);
        $writer->save(ConsentSettings::XML_PATH_ENABLED, '0');
        $writer->delete(ConsentSettings::XML_PATH_ENABLED, 'websites', self::WEBSITE);
        $writer->delete(ConsentSettings::XML_PATH_ENABLED, 'stores', self::STORE);
        self::service(ReinitableConfigInterface::class)->reinit();
    }

    protected function tearDown(): void
    {
        $writer = self::service(WriterInterface::class);
        $writer->delete(ConsentSettings::XML_PATH_ENABLED);
        $writer->delete(ConsentSettings::XML_PATH_ENABLED, 'websites', self::WEBSITE);
        $writer->delete(ConsentSettings::XML_PATH_ENABLED, 'stores', self::STORE);
        self::service(ReinitableConfigInterface::class)->reinit();
    }

    public function testTheContainerAnswersThePublishedReads(): void
    {
        self::assertInstanceOf(ConsentStatusReader::class, self::service(ConsentStatusInterface::class));
        self::assertInstanceOf(SetupProgress::class, self::service(SetupProgressInterface::class));
    }

    public function testBeforeSetupNothingIsLiveOrSetUp(): void
    {
        $status = $this->statusOfStore();

        self::assertFalse($status->isLive());
        self::assertFalse($status->isSetUp());
        self::assertSame(0, $status->getLiveStoreViews());
        self::assertNull($status->getSwitchedOnAt());
        self::assertNull($status->getSetupFinishedAt());
    }

    public function testSetupFinishedWithTheBannerOffIsSetUpAndNotLive(): void
    {
        $before = time();

        self::service(SetupProgressInterface::class)->markSetupFinished();
        $status = $this->statusOfStore();

        self::assertFalse($status->isLive());
        self::assertTrue($status->isSetUp());
        $this->assertBetween($before, $status->getSetupFinishedAt());
        $revision = $this->revisionFact($status);
        self::assertSame(
            (string) __('%1, not shown yet', self::service(PolicyRevisionInterface::class)->current()),
            $revision
        );
    }

    public function testSavingTheSwitchOnRecordsWhenAndSavingItOffForgetsIt(): void
    {
        $this->save('0');
        $before = time();

        $this->save('1');
        $live = $this->statusOfStore();

        self::assertTrue($live->isLive());
        self::assertTrue($live->isSetUp());
        self::assertGreaterThanOrEqual(1, $live->getLiveStoreViews());
        $this->assertBetween($before, $live->getSwitchedOnAt());

        $this->save('0');
        $off = $this->statusOfStore();

        self::assertFalse($off->isLive());
        self::assertNull($off->getSwitchedOnAt());
        self::assertNull(self::service(MilestonesInterface::class)->get('banner_on_default'));
        self::assertTrue($off->isSetUp(), 'a banner once switched on counts as set up');
    }

    public function testSavingTheSwitchOnForTheWebsiteRecordsTheWebsitesMoment(): void
    {
        $before = time();

        $this->save('1', (string) self::WEBSITE);

        $this->assertBetween(
            $before,
            self::service(MilestonesInterface::class)->get('banner_on_website_' . self::WEBSITE)
        );
        $this->assertBetween($before, $this->statusOfStore()->getSwitchedOnAt());
    }

    public function testAStoreViewSwitchedOnAloneIsLiveUntilItTakesItsWebsitesSwitchAgain(): void
    {
        $before = time();

        $this->save('1', null, (string) self::STORE);
        $live = $this->statusOfStore();

        self::assertTrue($live->isLive(), 'the store view reads its own switch while its website and default are off');
        self::assertSame(1, $live->getLiveStoreViews());
        $this->assertBetween(
            $before,
            self::service(MilestonesInterface::class)->get('banner_on_store_' . self::STORE)
        );
        $this->assertBetween($before, $live->getSwitchedOnAt());

        $this->inheritAtStore();
        $off = $this->statusOfStore();

        self::assertFalse($off->isLive(), 'with its own value gone it reads its website\'s, which is off');
        self::assertNull(self::service(MilestonesInterface::class)->get('banner_on_store_' . self::STORE));
    }

    public function testTheRevisionFactOfALiveBannerSaysWhenTheRevisionWasRaised(): void
    {
        $revision = self::service(PolicyRevisionInterface::class)->raise(RevisionCause::Manual, 'Overview test');
        $raisedAt = self::service(RevisionDateInterface::class)->raisedAt($revision);
        self::assertNotNull($raisedAt);
        $this->save('1');

        $status = $this->statusOfStore();

        self::assertSame($revision, $status->getRevision());
        self::assertSame($raisedAt->getTimestamp(), $status->getRevisionSince());
        self::assertSame(
            (string) __(
                '%1, since %2',
                $revision,
                self::service(DateWordingInterface::class)->day($raisedAt->getTimestamp())
            ),
            $this->revisionFact($status)
        );
    }

    /**
     * Save the switch through the configuration save model, at the default scope, for a website or a store view
     *
     * @param string $value
     * @param string|null $website
     * @param string|null $store
     * @return void
     */
    private function save(string $value, ?string $website = null, ?string $store = null): void
    {
        $this->saveField(['value' => $value], $website, $store);
    }

    /**
     * Give up the store view's own value of the switch through the configuration save model, as its "Use Website"
     * box does
     *
     * @return void
     */
    private function inheritAtStore(): void
    {
        $this->saveField(['inherit' => '1'], null, (string) self::STORE);
    }

    /**
     * Save the switch's field through the configuration save model
     *
     * @param array<string, string> $field
     * @param string|null $website
     * @param string|null $store
     * @return void
     */
    private function saveField(array $field, ?string $website, ?string $store): void
    {
        $config = Bootstrap::getObjectManager()->create(Config::class, [
            'data' => [
                'section' => self::SECTION,
                'website' => $website,
                'store' => $store,
                'groups' => ['general' => ['fields' => ['enabled' => $field]]],
            ],
        ]);
        self::assertInstanceOf(Config::class, $config);
        $config->save();
        self::service(ReinitableConfigInterface::class)->reinit();
    }

    private function statusOfStore(): ConsentStatusDataInterface
    {
        return self::service(ConsentStatusInterface::class)->forStore(self::STORE);
    }

    /**
     * The value of the revision fact
     *
     * @param ConsentStatusDataInterface $status
     * @return string
     */
    private function revisionFact(ConsentStatusDataInterface $status): string
    {
        foreach ($status->getFacts() as $fact) {
            if ($fact->getCode() === RevisionFact::CODE) {
                return $fact->getValue();
            }
        }
        self::fail('The status has no revision fact.');
    }

    /**
     * Assert a moment lies between a time taken before and now
     *
     * @param int $before
     * @param int|null $moment
     * @return void
     */
    private function assertBetween(int $before, ?int $moment): void
    {
        self::assertNotNull($moment);
        self::assertGreaterThanOrEqual($before, $moment);
        self::assertLessThanOrEqual(time(), $moment);
    }

    /**
     * A shared instance from the container, of the class asked for
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private static function service(string $class): object
    {
        $service = Bootstrap::getObjectManager()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
