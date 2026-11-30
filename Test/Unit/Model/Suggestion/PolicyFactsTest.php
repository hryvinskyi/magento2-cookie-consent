<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\DecidingWorld;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionTableFake;
use PHPUnit\Framework\TestCase;

/**
 * The facts a decision reads: each read on first need and kept, the declared trackers read again after a
 * declaration, and the run's and the day's counts
 */
class PolicyFactsTest extends TestCase
{
    private const DAY = '2026-11-14';

    /**
     * @var DecidingWorld
     */
    private DecidingWorld $world;

    protected function setUp(): void
    {
        $this->world = new DecidingWorld(new Observations(), new SuggestionTableFake());
    }

    public function testWithAutomaticDeclarationOffADecisionReadsNoProviderAndNoDayCount(): void
    {
        $this->world->settings->autoDeclare = false;
        $observation = $this->world->observations->add(1, '_vx', daysSeen: 5);
        $this->world->propose(1, 'model', 'statistics', '_vx', 1.0);
        $suggestions = $this->world->repository()->forObservation(1);
        self::assertCount(1, $suggestions);

        $verdict = $this->world->policy()->decide($observation, $suggestions, $this->world->create(self::DAY));

        self::assertSame('auto_off', $verdict->getCode());
        self::assertSame(['auto_declare'], $this->world->settings->reads);
        self::assertSame(0, $this->world->providers->reads);
        self::assertSame([], $this->world->table->autoDeclaredCalls);
    }

    public function testEachFactIsReadOnceForTheFactsLife(): void
    {
        $facts = $this->world->create(self::DAY);

        $facts->isKnownProvider('Known Ltd');
        $facts->isKnownProvider('Other');
        $facts->getDeclaredToday();
        $facts->getDeclaredToday();
        $facts->isAutoDeclare();
        $facts->isAutoDeclare();

        self::assertSame(1, $this->world->providers->reads);
        self::assertSame([['count', self::DAY]], $this->world->table->autoDeclaredCalls);
        self::assertSame(['auto_declare'], $this->world->settings->reads);
    }

    public function testTheDeclaredTrackersAreReadOnceAndAgainAfterADeclaration(): void
    {
        $facts = $this->world->create(self::DAY);
        $one = Observations::observation(1, '_one');
        $two = Observations::observation(2, '_two');

        self::assertFalse($facts->isTracked($one));
        self::assertFalse($facts->isTracked($two));
        self::assertSame(1, $this->world->declared->reads);

        $this->world->declared->patterns = ['_one'];
        self::assertFalse($facts->isTracked($one), 'Kept until a declaration is recorded.');
        $facts->recordDeclaration();

        self::assertTrue($facts->isTracked($one));
        self::assertSame(2, $this->world->declared->reads);
    }

    public function testTheStorageKindMatters(): void
    {
        $this->world->declared->patterns = ['_one'];

        $facts = $this->world->create(self::DAY);

        self::assertFalse($facts->isTracked(Observations::observation(1, '_one', StorageKind::LocalStorage)));
    }

    public function testADeclarationCountsForTheRunAndForTheDayRead(): void
    {
        $this->world->table->autoDeclaredOn = [9 => ['model' => self::DAY]];
        $facts = $this->world->create(self::DAY);

        self::assertSame(1, $facts->getDeclaredToday());
        $facts->recordDeclaration();

        self::assertSame(1, $facts->getDeclaredThisRun());
        self::assertSame(2, $facts->getDeclaredToday());
    }

    public function testADeclarationBeforeTheDayWasReadIsCountedOnceByTheRead(): void
    {
        $facts = $this->world->create(self::DAY);
        $facts->recordDeclaration();
        $this->world->table->autoDeclaredOn = [9 => ['model' => self::DAY]];

        self::assertSame(1, $facts->getDeclaredToday());
    }

    public function testEitherCapEndsWhatCanBeDeclared(): void
    {
        $this->world->settings->runCap = 1;
        $this->world->settings->dayCap = 5;
        $facts = $this->world->create(self::DAY);
        self::assertFalse($facts->isCapReached());
        $facts->recordDeclaration();
        self::assertTrue($facts->isCapReached());

        $this->world->settings->runCap = 5;
        $this->world->settings->dayCap = 1;
        $this->world->table->autoDeclaredOn = [9 => ['model' => self::DAY]];
        self::assertTrue($this->world->create(self::DAY)->isCapReached());
    }

    public function testCategoriesAreReadFromTheCategoryList(): void
    {
        $facts = $this->world->create(self::DAY);

        self::assertTrue($facts->isActiveCategory('statistics'));
        self::assertFalse($facts->isActiveCategory('retired'));
        self::assertFalse($facts->isActiveCategory('vanished'));
        self::assertTrue($facts->isEssentialCategory('necessary'));
        self::assertFalse($facts->isEssentialCategory('statistics'));
    }
}
