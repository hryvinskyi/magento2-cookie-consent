<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\DraftItemProviderInterface;
use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\AdminSetupWizard\Api\ScopeIdFactoryInterface;
use Hryvinskyi\AdminSetupWizard\Model\Saving\ConfigGroupsBuilder;
use Hryvinskyi\AdminSetupWizard\Model\Scope\ScopeId;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\LiveItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\LiveSave;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\LiveSwitchState;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\LiveSwitchFake;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The live item: its id, access rule, endpoint and slice; its save, which writes the banner's switch at the scope the
 * body names — the default scope, one website or one store view, and no other — through the section writer and
 * finishes setup, keeps a lower scope's own value, writes nothing for the value already stored, refuses a scope
 * outside the tree, and refuses a locked switch, a field's own refusal and a user without the section
 */
class LiveItemTest extends TestCase
{
    use ConsentWizardScenario;

    /**
     * @var LiveSwitchFake
     */
    private LiveSwitchFake $switch;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->switch = new LiveSwitchFake();
    }

    public function testItemAndSliceAreTheContracts(): void
    {
        $item = new LiveItem(new LiveSwitchState($this->switch, $this->switch));

        self::assertMatchesRegularExpression(DraftItemProviderInterface::ID_PATTERN, $item->getId());
        self::assertSame('live', $item->getId());
        self::assertSame('Hryvinskyi_CookieConsent::setup', $item->getAclResource());
        $this->assertContract($item->getEndpoints(), 'items', 'live', 'endpoints');
        self::assertSame(
            [
                'stored' => false,
                'setupFinished' => false,
                'scopes' => [
                    ['id' => 'website:1', 'name' => 'Main Website', 'own' => false, 'value' => false],
                    ['id' => 'store:1', 'name' => 'English', 'own' => false, 'value' => false],
                    ['id' => 'store:2', 'name' => 'Deutsch', 'own' => false, 'value' => false],
                    ['id' => 'website:2', 'name' => 'Wholesale', 'own' => false, 'value' => false],
                    ['id' => 'store:3', 'name' => 'Trade', 'own' => false, 'value' => false],
                ],
            ],
            $item->state()
        );
    }

    public function testSwitchingOnWritesThroughTheSectionWriterAtTheDefaultScopeAndFinishesSetup(): void
    {
        $this->switch->own = ['website:2' => '0', 'store:1' => '0'];

        $answer = $this->save()->save(['on' => true]);

        self::assertSame(
            [[
                'scope' => 'default',
                'section' => 'hryvinskyi_cookie_consent',
                'groups' => ['general' => ['fields' => ['enabled' => ['value' => '1']]]],
            ]],
            $this->switch->writes
        );
        self::assertSame(1, $this->switch->finishedCalls);
        self::assertSame(['saved', null, null], [$answer['outcome'], $answer['reason'], $answer['message']]);
        self::assertTrue($answer['stored']);
        self::assertTrue($answer['setupFinished']);
        self::assertSame(
            [
                ['id' => 'website:1', 'name' => 'Main Website', 'own' => false, 'value' => true],
                ['id' => 'store:1', 'name' => 'English', 'own' => true, 'value' => false],
                ['id' => 'store:2', 'name' => 'Deutsch', 'own' => false, 'value' => true],
                ['id' => 'website:2', 'name' => 'Wholesale', 'own' => true, 'value' => false],
                ['id' => 'store:3', 'name' => 'Trade', 'own' => false, 'value' => false],
            ],
            $answer['scopes'],
            'a website or store view with a value of its own keeps it; a store view without one reads its website'
        );
    }

    public function testKeepingTheBannerOffWritesNothingAndStillFinishesSetup(): void
    {
        $answer = $this->save()->save(['on' => false]);

        self::assertSame([], $this->switch->writes);
        self::assertSame(1, $this->switch->finishedCalls);
        self::assertSame(['saved', false, true], [$answer['outcome'], $answer['stored'], $answer['setupFinished']]);
    }

    public function testTheSameBodyTwiceWritesOnceAndAnswersTheSame(): void
    {
        $first = $this->save()->save(['on' => true]);
        $second = $this->save()->save(['on' => true]);

        self::assertCount(1, $this->switch->writes);
        self::assertSame($first, $second);
    }

    public function testALockedSwitchIsRefusedWithTheLocksReasonAndLeavesSetupUnfinished(): void
    {
        $this->switch->websites = ['website:1' => 'Main Website'];
        $this->switch->locks = ['default' => 'Locked in app/etc/env.php by your deployment configuration.'];

        $answer = $this->save()->save(['on' => true]);

        self::assertSame([], $this->switch->writes);
        self::assertSame(0, $this->switch->finishedCalls);
        $this->assertContract($answer, 'items', 'live', 'locked', 'answer');
    }

    public function testAFieldsOwnRefusalIsAnsweredWithItsMessage(): void
    {
        $this->switch->refusal = new LocalizedException(new Phrase('The banner cannot be switched on here.'));

        $answer = $this->save()->save(['on' => true]);

        self::assertSame(
            ['refused', 'refused', 'The banner cannot be switched on here.'],
            [$answer['outcome'], $answer['reason'], $answer['message']]
        );
        self::assertFalse($this->switch->finished);
    }

    public function testAUserWithoutTheSectionIsRefused(): void
    {
        $this->switch->allowed = false;

        $answer = $this->save()->save(['on' => true]);

        self::assertSame(['refused', 'not_allowed'], [$answer['outcome'], $answer['reason']]);
        self::assertSame([], $this->switch->writes);
        self::assertFalse($this->switch->finished);
    }

    public function testTheContractsBodiesGiveTheContractsAnswersOverItsShop(): void
    {
        $this->switch->websites = ['website:1' => 'Main Website'];
        $item = new LiveItem(new LiveSwitchState($this->switch, $this->switch));
        $this->assertContract($item->state(), 'items', 'live', 'state');

        $answer = $this->save()->save($this->contractBody('items', 'live', 'switchOn', 'body'));
        $this->assertContract($answer, 'items', 'live', 'switchOn', 'answer');

        $this->switch->own = [];
        $this->switch->finished = false;
        $answer = $this->save()->save($this->contractBody('items', 'live', 'keepOff', 'body'));
        $this->assertContract($answer, 'items', 'live', 'keepOff', 'answer');
    }

    public function testKeepingTheBannerOffForAWebsiteWritesThatWebsiteAlone(): void
    {
        $this->switch->own = ['default' => '1'];

        $answer = $this->save()->save(['on' => false, 'scope' => 'website:1']);

        self::assertSame(
            [[
                'scope' => 'website:1',
                'section' => 'hryvinskyi_cookie_consent',
                'groups' => ['general' => ['fields' => ['enabled' => ['value' => '0']]]],
            ]],
            $this->switch->writes
        );
        self::assertSame(1, $this->switch->finishedCalls);
        self::assertTrue($answer['stored'], 'the default scope stays as it was');
        self::assertSame(
            [
                ['id' => 'website:1', 'name' => 'Main Website', 'own' => true, 'value' => false],
                ['id' => 'store:1', 'name' => 'English', 'own' => false, 'value' => false],
                ['id' => 'store:2', 'name' => 'Deutsch', 'own' => false, 'value' => false],
                ['id' => 'website:2', 'name' => 'Wholesale', 'own' => false, 'value' => true],
                ['id' => 'store:3', 'name' => 'Trade', 'own' => false, 'value' => true],
            ],
            $answer['scopes'],
            'the website\'s store views follow it; the other website keeps reading the default scope'
        );
    }

    public function testKeepingTheBannerOffForAStoreViewWritesThatStoreViewAlone(): void
    {
        $this->switch->own = ['default' => '1'];

        $answer = $this->save()->save(['on' => false, 'scope' => 'store:2']);

        self::assertSame(
            [[
                'scope' => 'store:2',
                'section' => 'hryvinskyi_cookie_consent',
                'groups' => ['general' => ['fields' => ['enabled' => ['value' => '0']]]],
            ]],
            $this->switch->writes
        );
        self::assertSame(1, $this->switch->finishedCalls);
        self::assertTrue($answer['stored'], 'the default scope stays as it was');
        self::assertSame(
            [
                ['id' => 'website:1', 'name' => 'Main Website', 'own' => false, 'value' => true],
                ['id' => 'store:1', 'name' => 'English', 'own' => false, 'value' => true],
                ['id' => 'store:2', 'name' => 'Deutsch', 'own' => true, 'value' => false],
                ['id' => 'website:2', 'name' => 'Wholesale', 'own' => false, 'value' => true],
                ['id' => 'store:3', 'name' => 'Trade', 'own' => false, 'value' => true],
            ],
            $answer['scopes'],
            'its website and every other store view keep reading what they read'
        );
    }

    public function testSwitchingOnAStoreViewUnderAWebsiteThatIsOffWritesTheStoreViewAlone(): void
    {
        $this->switch->own = ['default' => '1', 'website:2' => '0'];

        $answer = $this->save()->save(['on' => true, 'scope' => 'store:3']);

        self::assertSame(['store:3'], array_column($this->switch->writes, 'scope'));
        self::assertSame(
            [false, true],
            [$this->valueAt($answer['scopes'], 'website:2'), $this->valueAt($answer['scopes'], 'store:3')]
        );
    }

    public function testAWebsiteThatAlreadyReadsTheChoiceIsNotWritten(): void
    {
        $this->switch->own = ['default' => '1', 'website:2' => '0'];

        $answer = $this->save()->save(['on' => false, 'scope' => 'website:2']);

        self::assertSame([], $this->switch->writes);
        self::assertSame(['saved', true], [$answer['outcome'], $answer['setupFinished']]);
    }

    public function testAWebsitesLockIsRefusedWhileTheDefaultScopeIsFree(): void
    {
        $this->switch->locks = ['website:1' => 'Locked in app/etc/env.php by your deployment configuration.'];

        $answer = $this->save()->save(['on' => true, 'scope' => 'website:1']);

        self::assertSame(['refused', 'locked'], [$answer['outcome'], $answer['reason']]);
        self::assertSame([], $this->switch->writes);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function scopesOutsideTheTree(): iterable
    {
        yield 'an unknown store view' => ['store:9'];
        yield 'an unknown website' => ['website:9'];
        yield 'no scope id' => [7];
    }

    #[DataProvider('scopesOutsideTheTree')]
    public function testAScopeOutsideTheTreeIsRefused(mixed $scope): void
    {
        try {
            $this->save()->save(['on' => false, 'scope' => $scope]);
            self::fail('A scope outside the tree was taken.');
        } catch (InvalidWizardRequestException) {
            self::assertSame([], $this->switch->writes);
            self::assertSame(0, $this->switch->finishedCalls);
        }
    }

    public function testTheContractsStoreViewBodyGivesItsAnswer(): void
    {
        $this->switch->websites = ['website:1' => 'Main Website'];
        $this->switch->own = ['default' => '1'];
        $this->switch->finished = true;
        $item = new LiveItem(new LiveSwitchState($this->switch, $this->switch));
        $this->assertContract($item->state(), 'items', 'live', 'keepOffStoreView', 'state');

        $answer = $this->save()->save($this->contractBody('items', 'live', 'keepOffStoreView', 'body'));

        $this->assertContract($answer, 'items', 'live', 'keepOffStoreView', 'answer');
    }

    public function testABodyWithoutAYesOrNoIsRefused(): void
    {
        $this->expectException(InvalidWizardRequestException::class);

        $this->save()->save(['on' => 'yes']);
    }

    /**
     * The value a scope reads in an answer's scopes; null when the scope is not among them
     *
     * @param list<array{id: string, name: string, own: bool, value: bool}> $scopes
     * @param string $scopeId
     * @return bool|null
     */
    private function valueAt(array $scopes, string $scopeId): ?bool
    {
        foreach ($scopes as $scope) {
            if ($scope['id'] === $scopeId) {
                return $scope['value'];
            }
        }

        return null;
    }

    /**
     * The save over the fake shop
     *
     * @return LiveSave
     */
    private function save(): LiveSave
    {
        return $this->saveOver($this->switch);
    }

    /**
     * The save over a fake shop
     *
     * @param LiveSwitchFake $switch
     * @return LiveSave
     */
    private function saveOver(LiveSwitchFake $switch): LiveSave
    {
        $scopeIds = $this->createMock(ScopeIdFactoryInterface::class);
        $scopeIds->method('create')->willReturnCallback(static fn (string $id): ScopeId => new ScopeId($id));

        return new LiveSave(
            new LiveSwitchState($switch, $switch),
            $switch,
            $switch,
            new ConfigGroupsBuilder(),
            $switch,
            $scopeIds,
            $switch
        );
    }
}
