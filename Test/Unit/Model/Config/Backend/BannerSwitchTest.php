<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Banner\Preview\InheritedValuesInterface;
use Hryvinskyi\CookieConsent\Model\Config\Backend\BannerSwitch;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMoments;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The banner's switch: off to on records the scope's moment, on to off forgets it, a save that changes nothing
 * touches nothing, and a scope that gives up its own value follows the one level up
 */
class BannerSwitchTest extends TestCase
{
    use BackendModelCollaborators;

    private const NOW = 1794528000;

    /**
     * @var MilestonesFake
     */
    private MilestonesFake $milestones;

    /**
     * Each scope the inherited value was asked for, as website id and store view id
     *
     * @var list<array{int, int}>
     */
    public array $inheritedAsked = [];

    protected function setUp(): void
    {
        $this->milestones = new MilestonesFake();
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function off(): array
    {
        return ['stored off' => ['0'], 'never stored' => [null], 'empty' => ['']];
    }

    #[DataProvider('off')]
    public function testASaveFromOffToOnRecordsTheScopesMomentAndTheFirstOne(mixed $before): void
    {
        $this->model('default', 0, $before, '1')->afterSave();

        self::assertSame(self::NOW, $this->milestones->get('banner_on_default'));
        self::assertSame(self::NOW, $this->milestones->get(SwitchOnMoments::FIRST));
    }

    public function testAWebsiteSaveRecordsTheWebsitesMoment(): void
    {
        $this->model('websites', 3, '0', '1')->afterSave();

        self::assertSame(self::NOW, $this->milestones->get('banner_on_website_3'));
        self::assertNull($this->milestones->get('banner_on_default'));
    }

    public function testASaveFromOnToOffForgetsTheScopesMomentOnly(): void
    {
        $this->milestones->moments = ['banner_on_website_3' => 100, SwitchOnMoments::FIRST => 100];

        $this->model('websites', 3, '1', '0')->afterSave();

        self::assertNull($this->milestones->get('banner_on_website_3'));
        self::assertSame(100, $this->milestones->get(SwitchOnMoments::FIRST));
    }

    public function testASaveThatLeavesTheBannerOnKeepsTheMomentItWentOn(): void
    {
        $this->milestones->moments = ['banner_on_default' => 100];

        $this->model('default', 0, '1', '1')->afterSave();

        self::assertSame([], $this->milestones->calls);
    }

    #[DataProvider('off')]
    public function testASaveThatLeavesTheBannerOffTouchesNothing(mixed $before): void
    {
        $this->model('default', 0, $before, '0')->afterSave();

        self::assertSame([], $this->milestones->calls);
    }

    public function testAWebsiteThatGivesUpItsOwnOnValueForADefaultOffForgetsItsMoment(): void
    {
        $this->milestones->moments = ['banner_on_website_3' => 100];

        $this->model('websites', 3, '1', '1', '0')->afterDelete();

        self::assertNull($this->milestones->get('banner_on_website_3'));
    }

    public function testAWebsiteThatGivesUpItsOwnOffValueForADefaultOnRecordsTheMoment(): void
    {
        $this->model('websites', 3, '0', '0', '1')->afterDelete();

        self::assertSame(self::NOW, $this->milestones->get('banner_on_website_3'));
        self::assertSame([[3, 0]], $this->inheritedAsked, 'the website inherits from the default scope');
    }

    public function testAStoreViewSaveRecordsTheStoreViewsMoment(): void
    {
        $this->model('stores', 5, '0', '1')->afterSave();

        self::assertSame(self::NOW, $this->milestones->get('banner_on_store_5'));
        self::assertNull($this->milestones->get('banner_on_website_3'));
        self::assertNull($this->milestones->get('banner_on_default'));
    }

    public function testAStoreViewThatGivesUpItsOwnOffValueFollowsItsWebsite(): void
    {
        $model = $this->model('stores', 5, '0', '0', '1');

        $model->afterDelete();

        self::assertSame(self::NOW, $this->milestones->get('banner_on_store_5'));
        self::assertSame([[0, 5]], $this->inheritedAsked, 'the store view inherits from its website');
    }

    public function testAStoreViewThatGivesUpItsOwnOnValueForAWebsiteOffForgetsItsMoment(): void
    {
        $this->milestones->moments = ['banner_on_store_5' => 100];

        $this->model('stores', 5, '1', '1', '0')->afterDelete();

        self::assertNull($this->milestones->get('banner_on_store_5'));
    }

    /**
     * The switch's backend model in a scope, the value there before the save, the submitted one, and the value the
     * scope inherits
     *
     * @param string $scope
     * @param int $scopeId
     * @param mixed $before
     * @param string $submitted
     * @param string|null $inherited the value one level up; the value before the save when not given
     * @return BannerSwitch
     */
    private function model(
        string $scope,
        int $scopeId,
        mixed $before,
        string $submitted,
        ?string $inherited = null
    ): BannerSwitch {
        $config = new class ($before) extends ScopeConfigFake {
            public function __construct(private readonly mixed $scoped)
            {
                parent::__construct();
            }

            public function getValue($path, $scopeType = 'default', $scopeCode = null)
            {
                parent::getValue($path, $scopeType, $scopeCode);

                return $this->scoped;
            }
        };
        $upValue = $inherited ?? (is_scalar($before) ? (string) $before : '');
        $up = new class ($upValue, $this) implements InheritedValuesInterface {
            public function __construct(private readonly string $value, private readonly BannerSwitchTest $test)
            {
            }

            public function at(int $websiteId, int $storeId, array $paths): array
            {
                $this->test->inheritedAsked[] = [$websiteId, $storeId];

                return array_fill_keys($paths, $this->value);
            }
        };
        $model = new BannerSwitch(
            $this->context(),
            $this->registry(),
            $config,
            $this->cacheTypes(),
            new SwitchOnMoments($this->milestones),
            new ClockFake(self::NOW),
            $up
        );
        $model->setPath(ConsentSettings::XML_PATH_ENABLED);
        $model->setScope($scope);
        $model->setScopeId($scopeId);
        $model->setValue($submitted);

        return $model;
    }
}
