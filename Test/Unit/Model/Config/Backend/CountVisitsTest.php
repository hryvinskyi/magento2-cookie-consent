<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\Backend\CountVisits;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettings;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Switching counting on records when; switching it off forgets that; a save that changes nothing touches nothing
 */
class CountVisitsTest extends TestCase
{
    use BackendModelCollaborators;

    private const NOW = 1794528000;

    /**
     * @var MilestonesFake
     */
    private MilestonesFake $milestones;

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
    public function testASaveFromOffToOnRecordsTheMoment(mixed $before): void
    {
        $this->model($before, '1')->afterSave();

        self::assertSame([['record', VisitSettingsInterface::COUNTING_SINCE, self::NOW]], $this->milestones->calls);
        self::assertSame(self::NOW, $this->milestones->get(VisitSettingsInterface::COUNTING_SINCE));
    }

    public function testASaveFromOnToOffForgetsTheMoment(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::NOW - 86400;

        $this->model('1', '0')->afterSave();

        self::assertSame([['clear', VisitSettingsInterface::COUNTING_SINCE, null]], $this->milestones->calls);
        self::assertNull($this->milestones->get(VisitSettingsInterface::COUNTING_SINCE));
    }

    public function testASaveThatLeavesCountingOnKeepsTheMomentItBegan(): void
    {
        $this->milestones->moments[VisitSettingsInterface::COUNTING_SINCE] = self::NOW - 86400;

        $this->model('1', '1')->afterSave();

        self::assertSame([], $this->milestones->calls);
        self::assertSame(self::NOW - 86400, $this->milestones->get(VisitSettingsInterface::COUNTING_SINCE));
    }

    #[DataProvider('off')]
    public function testASaveThatLeavesCountingOffTouchesNothing(mixed $before): void
    {
        $this->model($before, '0')->afterSave();

        self::assertSame([], $this->milestones->calls);
    }

    /**
     * The switch's backend model at the default scope, the stored value before the save and the submitted one
     *
     * @param mixed $before
     * @param string $submitted
     * @return CountVisits
     */
    private function model(mixed $before, string $submitted): CountVisits
    {
        $model = new CountVisits(
            $this->context(),
            $this->registry(),
            new ScopeConfigFake([VisitSettings::XML_PATH_COUNT_VISITS => $before]),
            $this->cacheTypes(),
            $this->milestones,
            new ClockFake(self::NOW)
        );
        $model->setPath(VisitSettings::XML_PATH_COUNT_VISITS);
        $model->setScope('default');
        $model->setValue($submitted);

        return $model;
    }
}
