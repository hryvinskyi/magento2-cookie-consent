<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed;

use Hryvinskyi\AdminSetupWizard\Api\ScopeIdFactoryInterface;
use Hryvinskyi\AdminSetupWizard\Model\Scope\ScopeId;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\CollectionState;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\CollectionSwitch;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed\Fake\CollectionSettingFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\BrowserReportSettingsFake;
use PHPUnit\Framework\TestCase;

/**
 * Whether names are collected, as the Observed page shows it: on while any website collects, the one visit in so
 * many that reports, and the days a name is kept; switching it on stores the setting at the default scope and says
 * which websites still keep it off with a value of their own
 */
class CollectionTest extends TestCase
{
    public function testTheContractsCollectionIsOnWithOneVisitInTenReporting(): void
    {
        $setting = new CollectionSettingFake(own: ['default' => '1']);

        self::assertSame(ObservedFixture::at('collection'), $this->state($setting, 0.1)->state());
    }

    public function testCollectionIsOffWhileNoWebsiteCollects(): void
    {
        $setting = new CollectionSettingFake();

        self::assertFalse($this->state($setting)->state()['on']);
    }

    public function testOneWebsiteThatCollectsSwitchesThePageOn(): void
    {
        $setting = new CollectionSettingFake(own: ['default' => '0', 'website:2' => '1']);

        self::assertTrue($this->state($setting)->state()['on']);
    }

    public function testWithoutWebsitesTheDefaultScopeDecides(): void
    {
        self::assertTrue($this->state(new CollectionSettingFake([], ['default' => '1']))->state()['on']);
        self::assertFalse($this->state(new CollectionSettingFake([], ['default' => '0']))->state()['on']);
    }

    public function testTheWebsitesThatKeepCollectionOffWithAValueOfTheirOwnAreNamed(): void
    {
        $setting = new CollectionSettingFake(own: ['default' => '1', 'website:1' => '1', 'website:2' => '0']);

        self::assertSame(['Wholesale'], $this->state($setting)->offWebsites());
    }

    public function testAWebsiteThatInheritsIsNotNamedOff(): void
    {
        self::assertSame([], $this->state(new CollectionSettingFake(own: ['default' => '0']))->offWebsites());
    }

    public function testTheSampleIsTheOneVisitInSoManyThatReports(): void
    {
        $state = $this->state(new CollectionSettingFake());

        self::assertSame(0, $state->sampleEvery(0.0));
        self::assertSame(1, $state->sampleEvery(1.0));
        self::assertSame(10, $state->sampleEvery(0.1));
        self::assertSame(3, $state->sampleEvery(0.33));
        self::assertSame(1, $state->sampleEvery(0.9));
    }

    public function testStartingStoresTheSettingAtTheDefaultScopeAndAnswersTheCollectionAfter(): void
    {
        $setting = new CollectionSettingFake(own: ['default' => '0', 'website:2' => '0']);

        $answer = $this->switch($setting)->start();

        self::assertSame(
            [[
                'scope' => 'default',
                'section' => 'hryvinskyi_cookie_consent',
                'groups' => ['observations' => ['fields' => ['enabled' => ['value' => '1']]]],
            ]],
            $setting->writes
        );
        self::assertTrue($answer['collection']['on']);
        self::assertSame(['Wholesale'], $answer['offWebsites']);
    }

    private function state(CollectionSettingFake $setting, float $sample = 0.1): CollectionState
    {
        return new CollectionState(
            $setting,
            new BrowserReportSettingsFake(sample: $sample),
            new ObservationSettingsFake()
        );
    }

    private function switch(CollectionSettingFake $setting): CollectionSwitch
    {
        $scopeIds = $this->createStub(ScopeIdFactoryInterface::class);
        $scopeIds->method('create')->willReturnCallback(static fn (string $id): ScopeId => new ScopeId($id));

        return new CollectionSwitch($setting, $scopeIds, $this->state($setting));
    }
}
