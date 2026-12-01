<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerDraft;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditing;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\ManualTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\RuleCheckedTrackerRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * What the declaration editor does to a tracker: a tracker a person types is of source "hand" and its texts go to the
 * scope being edited; a saved tracker keeps its kind; a built-in one keeps everything but its texts; a default text
 * typed as the source phrase stays the phrase; and every refusal reaches the caller as the tracker rules' reason
 */
class TrackerEditingTest extends TestCase
{
    /**
     * @var RuleCheckedTrackerRepositoryFake
     */
    private RuleCheckedTrackerRepositoryFake $repository;

    protected function setUp(): void
    {
        $this->repository = new RuleCheckedTrackerRepositoryFake();
    }

    public function testATrackerAddedInTheDefaultTextsIsStoredWithItsTextsAndSourceHand(): void
    {
        $added = $this->editing()->add(
            $this->draft(
                '  _ab_bucket ',
                'marketing',
                'Meta',
                'https://meta.example/privacy',
                ' Keeps a test group. ',
                '1 year'
            ),
            0
        );

        self::assertSame('_ab_bucket', $added->getPattern());
        self::assertSame(TrackerInterface::SOURCE_HAND, $added->getSource());
        self::assertSame('Meta', $added->getProvider());
        self::assertSame('https://meta.example/privacy', $added->getProviderUrl());
        self::assertSame('Keeps a test group.', $added->getText(0)?->getPurpose());
        self::assertSame('1 year', $added->getText(0)->getRetention());
        self::assertSame([1], array_keys($this->repository->stored));
    }

    public function testATrackerAddedInAStoreViewHasNoDefaultTextAndItsTextsAreTheStoreViews(): void
    {
        $draft = $this->draft('_ab_bucket', 'statistics', purpose: 'Hält eine Testgruppe.', retention: '1 Jahr');
        $added = $this->editing()->add($draft, 2);

        self::assertNull($added->getText(0));
        self::assertSame('Hält eine Testgruppe.', $added->getText(2)?->getPurpose());
        self::assertSame('1 Jahr', $added->getText(2)->getRetention());
    }

    public function testAnEmptyNameIsRefusedAsAnEmptyPattern(): void
    {
        $refusal = $this->refusal(fn () => $this->editing()->add($this->draft('   ', 'statistics'), 0));

        self::assertSame(TrackerRuleReason::PatternInvalid, $refusal->getReason());
        self::assertSame(InvalidPatternReason::Empty, $refusal->getPatternReason());
        self::assertSame([], $this->repository->stored);
    }

    public function testANameAnotherTrackerOfTheKindHasIsRefusedButTheSameNameInAnotherKindIsNot(): void
    {
        $this->repository->hold(new TrackerFake('_ga', categoryCode: 'statistics'));

        $refusal = $this->refusal(fn () => $this->editing()->add($this->draft('_ga', 'marketing'), 0));
        $other = $this->editing()->add($this->draft('_ga', 'marketing', kind: StorageKind::LocalStorage), 0);

        self::assertSame(TrackerRuleReason::PatternTaken, $refusal->getReason());
        self::assertSame(StorageKind::LocalStorage, $other->getStorageKind());
    }

    public function testACategoryThatDoesNotExistIsRefused(): void
    {
        $refusal = $this->refusal(fn () => $this->editing()->add($this->draft('_x', 'nowhere'), 0));

        self::assertSame(TrackerRuleReason::CategoryUnknown, $refusal->getReason());
    }

    public function testEditingTheDefaultTextsChangesTheFieldsAndTheDefaultText(): void
    {
        $id = $this->held(new TrackerFake('_ga', categoryCode: 'statistics', provider: 'Google'));

        $updated = $this->editing()->update(
            $id,
            $this->draft('_ga_new', 'marketing', 'Alphabet', purpose: 'Counts visits.', retention: '2 years'),
            0
        );

        self::assertSame('_ga_new', $updated->getPattern());
        self::assertSame('marketing', $updated->getCategoryCode());
        self::assertSame('Alphabet', $updated->getProvider());
        self::assertSame('Counts visits.', $updated->getText(0)?->getPurpose());
        self::assertSame('_ga_new', $this->repository->getById($id)->getPattern());
    }

    public function testEditingAStoreViewChangesItsTextAndLeavesTheDefaultTextAlone(): void
    {
        $tracker = new TrackerFake('_ga', categoryCode: 'statistics');
        $tracker->setText(0, 'Counts visits.', '2 years');
        $id = $this->held($tracker);

        $draft = $this->draft('_ga', 'statistics', purpose: 'Zählt Besuche.', retention: '2 Jahre');
        $updated = $this->editing()->update($id, $draft, 1);

        self::assertSame('Counts visits.', $updated->getText(0)?->getPurpose());
        self::assertSame('Zählt Besuche.', $updated->getText(1)?->getPurpose());
        self::assertSame('2 Jahre', $updated->getText(1)->getRetention());
    }

    public function testAStoreViewWhoseTwoTextsAreEmptyLosesItsText(): void
    {
        $tracker = new TrackerFake('_ga', categoryCode: 'statistics');
        $tracker->setText(1, 'Zählt Besuche.', '2 Jahre');
        $id = $this->held($tracker);

        $updated = $this->editing()->update($id, $this->draft('_ga', 'statistics'), 1);

        self::assertNull($updated->getText(1));
    }

    public function testADefaultTextTypedAsTheSourcePhraseStaysThePhrase(): void
    {
        $id = $this->held(new TrackerFake(
            '_clck',
            categoryCode: 'statistics',
            origin: TrackerInterface::ORIGIN_CATALOG,
            purposePhrase: 'Recognises a returning visitor.',
            retentionPhrase: '1 year'
        ));

        $updated = $this->editing()->update(
            $id,
            $this->draft('_clck', 'statistics', purpose: 'Recognises a returning visitor.', retention: '1 year'),
            0
        );

        self::assertNull($updated->getText(0), 'nothing typed, so the storefronts keep translating the phrase');
    }

    public function testTheKindOfASavedTrackerIsNotChanged(): void
    {
        $id = $this->held(new TrackerFake('_ga', categoryCode: 'statistics'));

        $draft = $this->draft('_ga', 'statistics', kind: StorageKind::LocalStorage);

        $refusal = $this->refusal(fn () => $this->editing()->update($id, $draft, 0));

        self::assertSame(TrackerRuleReason::KindChanged, $refusal->getReason());
        self::assertSame(StorageKind::Cookie, $this->repository->getById($id)->getStorageKind());
    }

    public function testABuiltInTrackerKeepsItsNameCategoryAndProviderButItsPurposeIsEditable(): void
    {
        $id = $this->held($this->builtIn());

        $renamed = $this->refusal(fn () => $this->update($id, $this->draft('form_key_2', 'necessary', 'Shop')));
        $moved = $this->refusal(fn () => $this->update($id, $this->draft('form_key', 'marketing', 'Shop')));
        $rebranded = $this->refusal(fn () => $this->update($id, $this->draft('form_key', 'necessary', 'Other')));
        $relinked = $this->refusal(
            fn () => $this->update($id, $this->draft('form_key', 'necessary', 'Shop', 'https://shop.example/privacy'))
        );
        $reworded = $this->update($id, $this->draft('form_key', 'necessary', 'Shop', purpose: 'Guards forms.'));

        foreach ([$renamed, $moved, $rebranded, $relinked] as $refusal) {
            self::assertSame(TrackerRuleReason::RequiredLocked, $refusal->getReason());
        }
        self::assertSame('Guards forms.', $reworded->getText(0)?->getPurpose());
    }

    public function testTheStoresNameAsTheEditorShowsItKeepsTheStoreAsProviderOfABuiltInTracker(): void
    {
        $id = $this->held(new TrackerFake(
            'form_key',
            categoryCode: 'necessary',
            provider: TrackerInterface::PROVIDER_STORE,
            required: true,
            origin: TrackerInterface::ORIGIN_CATALOG,
            purposePhrase: 'Protects forms'
        ));

        $updated = $this->editing()->update($id, $this->draft('form_key', 'necessary', 'Northwind'), 2);

        self::assertSame(TrackerInterface::PROVIDER_STORE, $updated->getProvider());
    }

    public function testATrackerTypedWithTheStoresNameOfTheScopeIsTheStoresAndAnotherNameIsKept(): void
    {
        $own = $this->editing()->add($this->draft('_own', 'statistics', 'Northwind'), 2);
        $default = $this->editing()->add($this->draft('_default', 'statistics', 'Northwind'), 0);

        self::assertSame(TrackerInterface::PROVIDER_STORE, $own->getProvider());
        self::assertSame('Northwind', $default->getProvider(), 'the default scope goes by another name');
    }

    public function testABuiltInTrackerIsNeverRemoved(): void
    {
        $id = $this->held($this->builtIn());

        $refusal = $this->refusal(fn () => $this->editing()->remove($id));

        self::assertSame(TrackerRuleReason::RequiredLocked, $refusal->getReason());
        self::assertSame([], $this->repository->deleted);
    }

    public function testATrackerIsRemovedAndAnUnknownOneIsReported(): void
    {
        $id = $this->held(new TrackerFake('_ga', categoryCode: 'statistics'));

        $this->editing()->remove($id);

        self::assertSame([$id], $this->repository->deleted);
        $this->expectException(NoSuchEntityException::class);
        $this->editing()->remove($id);
    }

    public function testUpdatingATrackerThatIsGoneIsReported(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->editing()->update(99, $this->draft('_ga', 'statistics'), 0);
    }

    private function editing(): TrackerEditing
    {
        return new TrackerEditing(
            $this->repository,
            new ManualTrackerFactoryFake(),
            new StoreProviderFake([0 => 'Main Website Store', 2 => 'Northwind'])
        );
    }

    private function update(int $id, TrackerDraftInterface $draft): TrackerInterface
    {
        return $this->editing()->update($id, $draft, 0);
    }

    private function held(TrackerFake $tracker): int
    {
        return (int) $this->repository->hold($tracker)->id;
    }

    private function builtIn(): TrackerFake
    {
        return new TrackerFake(
            'form_key',
            categoryCode: 'necessary',
            provider: 'Shop',
            required: true,
            origin: TrackerInterface::ORIGIN_CATALOG,
            purposePhrase: 'Protects forms'
        );
    }

    private function draft(
        string $pattern,
        string $category,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = '',
        StorageKind $kind = StorageKind::Cookie
    ): TrackerDraftInterface {
        return new TrackerDraft($pattern, $kind, $category, $provider, $providerUrl, $purpose, $retention);
    }

    private function refusal(callable $change): TrackerRuleException
    {
        try {
            $change();
        } catch (TrackerRuleException $exception) {
            return $exception;
        }
        self::fail('The change was not refused.');
    }
}
