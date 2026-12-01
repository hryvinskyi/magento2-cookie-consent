<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationBuilder;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StoreCategoriesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\StoreProviderFake;
use PHPUnit\Framework\TestCase;

/**
 * The trackers are grouped under the store's active categories in the policy's order, ordered by provider and
 * pattern, and worded by the store's text, then the default text, then their phrase translated in one call
 */
class DeclarationBuilderTest extends TestCase
{
    private const STORE = 2;

    /**
     * @var PhraseTranslatorFake
     */
    private PhraseTranslatorFake $translator;

    /**
     * @var DeclarationRowsFake
     */
    private DeclarationRowsFake $rows;

    /**
     * @var StoreCategoriesFake
     */
    private StoreCategoriesFake $categories;

    protected function setUp(): void
    {
        $this->translator = new PhraseTranslatorFake();
        $this->rows = new DeclarationRowsFake();
        $policyCategories = new PolicyCategoryFactoryFake();
        $this->categories = new StoreCategoriesFake([
            $policyCategories->create('necessary', true, 'Necessary', 'Always on'),
            $policyCategories->create('preferences', false, 'Preferences', 'Remembers choices'),
            $policyCategories->create('statistics', false, 'Statistics', 'Counts visits'),
        ]);
    }

    public function testEveryActiveCategoryIsListedInThePolicysOrderWithItsWordingAlsoWhenEmpty(): void
    {
        $this->rows->add('form_key', 'necessary', 'Magento');

        $declaration = $this->build();

        self::assertSame(
            [
                ['necessary', true, 'Necessary', 'Always on', ['form_key']],
                ['preferences', false, 'Preferences', 'Remembers choices', []],
                ['statistics', false, 'Statistics', 'Counts visits', []],
            ],
            array_map(
                static fn (DeclarationCategoryInterface $category): array => [
                    $category->getCode(),
                    $category->isEssential(),
                    $category->getName(),
                    $category->getDescription(),
                    array_map(
                        static fn (DeclarationTrackerInterface $tracker): string => $tracker->getPattern(),
                        $category->getTrackers()
                    ),
                ],
                $declaration->getCategories()
            )
        );
        self::assertSame([self::STORE], $this->rows->reads);
    }

    public function testATrackerOfAnInactiveOrMissingCategoryAppearsNowhere(): void
    {
        $this->rows->add('_ga', 'marketing', 'Analytics');
        $this->rows->add('_gone', 'deleted_category', 'Nobody', 'A phrase of a hidden tracker');
        $this->rows->add('store', 'necessary', 'Magento');

        $declaration = $this->build();

        self::assertSame(['store'], $this->patterns($declaration, 'necessary'));
        self::assertSame([], $this->patterns($declaration, 'preferences'));
        self::assertSame([], $this->patterns($declaration, 'statistics'));
        self::assertSame([], $this->translator->calls, 'A hidden tracker\'s phrase is not translated.');
    }

    public function testWithinACategoryTrackersGoByProviderIgnoringCaseAnEmptyProviderLastThenByPattern(): void
    {
        $this->rows->add('zeta', 'statistics', '');
        $this->rows->add('b_second', 'statistics', 'beta');
        $this->rows->add('alpha_z', 'statistics', 'Alpha');
        $this->rows->add('a_first', 'statistics', 'Beta');
        $this->rows->add('alpha_a', 'statistics', 'alpha');
        $this->rows->add('10', 'statistics', '');
        $this->rows->add('9', 'statistics', '');

        self::assertSame(
            ['alpha_a', 'alpha_z', 'a_first', 'b_second', '10', '9', 'zeta'],
            $this->patterns($this->build(), 'statistics')
        );
    }

    public function testATrackerTheStoreSetsIsNamedAndOrderedByTheStoresNameOnTheStoreView(): void
    {
        $this->rows->add('_counter', 'statistics', 'Counter');
        $this->rows->add('_own', 'statistics', TrackerInterface::PROVIDER_STORE);
        $this->rows->add('_aardvark', 'statistics', 'Aardvark');

        $trackers = $this->build()->getCategories()[2]->getTrackers();

        self::assertSame(
            [['_aardvark', 'Aardvark'], ['_counter', 'Counter'], ['_own', 'Northwind']],
            array_map(
                static fn (DeclarationTrackerInterface $tracker): array => [
                    $tracker->getPattern(),
                    $tracker->getProvider(),
                ],
                $trackers
            )
        );
    }

    public function testTheSamePatternOfTwoStorageKindsGoesByKind(): void
    {
        $this->rows->add('_shared', 'statistics', 'Shop', '', '', 'session_storage');
        $this->rows->add('_shared', 'statistics', 'Shop', '', '', 'cookie');

        $trackers = $this->build()->getCategories()[2]->getTrackers();

        self::assertSame(StorageKind::Cookie, $trackers[0]->getStorageKind());
        self::assertSame(StorageKind::SessionStorage, $trackers[1]->getStorageKind());
    }

    public function testTheStoreTextWinsOverTheDefaultTextWhichWinsOverThePhrase(): void
    {
        $tracker = $this->rows->add('_pref', 'preferences', 'Shop', 'Phrase purpose', 'Phrase retention');
        $this->rows->text($tracker, 0, 'Default purpose', 'Default retention');
        $this->rows->text($tracker, self::STORE, 'Store purpose', '');

        $read = $this->build()->getCategories()[1]->getTrackers()[0];

        self::assertSame('Store purpose', $read->getPurpose());
        self::assertSame('Default retention', $read->getRetention());
        self::assertSame([], $this->translator->calls, 'Nothing fell through to a phrase.');
    }

    public function testAFieldNeitherTextSetsIsThePhraseTranslatedForTheStore(): void
    {
        $tracker = $this->rows->add('_pref', 'preferences', 'Shop', 'Phrase purpose', 'Phrase retention');
        $this->rows->text($tracker, 0, '', 'Default retention');

        $read = $this->build()->getCategories()[1]->getTrackers()[0];

        self::assertSame(self::STORE . ':Phrase purpose', $read->getPurpose());
        self::assertSame('Default retention', $read->getRetention());
        self::assertSame([[self::STORE, ['Phrase purpose']]], $this->translator->calls);
    }

    public function testATextOfAnotherStoreIsNotRead(): void
    {
        $tracker = $this->rows->add('_pref', 'preferences', 'Shop', 'Phrase purpose', 'Phrase retention');
        $this->rows->text($tracker, 1, 'Other store', 'Other retention');

        $read = $this->build()->getCategories()[1]->getTrackers()[0];

        self::assertSame(self::STORE . ':Phrase purpose', $read->getPurpose());
        self::assertSame(self::STORE . ':Phrase retention', $read->getRetention());
    }

    public function testAFieldWithNoTextAndNoPhraseIsEmpty(): void
    {
        $this->rows->add('_typed', 'preferences', 'Shop');

        $read = $this->build()->getCategories()[1]->getTrackers()[0];

        self::assertSame('', $read->getPurpose());
        self::assertSame('', $read->getRetention());
        self::assertSame([], $this->translator->calls);
    }

    public function testEveryPhraseThatFellThroughIsTranslatedInOneCallEachOnce(): void
    {
        $this->rows->add('form_key', 'necessary', 'Magento', 'Protects forms.', '1 day');
        $typed = $this->rows->add('store', 'necessary', 'Magento', 'Remembers the store.', '1 year');
        $this->rows->text($typed, 0, 'Typed purpose', '');
        $this->rows->add('_pref', 'preferences', 'Shop', 'Protects forms.', '1 year');

        $this->build();

        self::assertSame([[self::STORE, ['Protects forms.', '1 day', '1 year']]], $this->translator->calls);
    }

    public function testATrackerNotYetReviewedIsShownAsAnyOther(): void
    {
        $this->rows->add('_auto', 'statistics', 'Advisor', 'Counts visits.', '1 year');

        $read = $this->build()->getCategories()[2]->getTrackers();

        self::assertCount(1, $read);
        self::assertSame('_auto', $read[0]->getPattern());
    }

    public function testTheTrackersFieldsAreCarriedAsStored(): void
    {
        $this->rows->add('_pixel', 'statistics', 'Shop', '', '', 'pixel', 'https://shop.example/privacy');

        $read = $this->build()->getCategories()[2]->getTrackers()[0];

        self::assertSame('_pixel', $read->getPattern());
        self::assertSame(StorageKind::Pixel, $read->getStorageKind());
        self::assertSame('Shop', $read->getProvider());
        self::assertSame('https://shop.example/privacy', $read->getProviderUrl());
    }

    public function testARowASaveCouldNotHaveWrittenIsLeftOut(): void
    {
        $this->rows->add('_unknown_kind', 'statistics', 'Shop', 'Phrase', '', 'flash');
        $this->rows->add('bad pattern!', 'statistics', 'Shop', 'Phrase', '');
        $this->rows->add('_kept', 'statistics', 'Shop');

        self::assertSame(['_kept'], $this->patterns($this->build(), 'statistics'));
        self::assertSame([], $this->translator->calls);
    }

    public function testAStoreWithoutAStorefrontHasNoDeclaration(): void
    {
        $exception = $this->unavailable(new StorefrontStoresFake([1]));

        self::assertSame(PolicyUnavailableReason::UnknownStore, $exception->getReason());
        self::assertSame([], $this->rows->reads);
    }

    public function testWordingThatCannotBeReadMakesTheDeclarationUnavailable(): void
    {
        $this->categories->failure = new StoreEnvironmentException('The store cannot be entered.');

        $exception = $this->unavailable();

        self::assertSame(PolicyUnavailableReason::StoreEnvironment, $exception->getReason());
        self::assertInstanceOf(StoreEnvironmentException::class, $exception->getPrevious());
    }

    public function testACategoryThatCannotBeDeclaredMakesTheDeclarationUnavailable(): void
    {
        $this->categories->failure = new InvalidPolicyException(InvalidPolicyReason::InvalidCode);

        self::assertSame(PolicyUnavailableReason::InvalidPolicy, $this->unavailable()->getReason());
    }

    private function unavailable(?StorefrontStoresFake $stores = null): PolicyUnavailableException
    {
        try {
            $this->build($stores);
        } catch (PolicyUnavailableException $exception) {
            self::assertSame(self::STORE, $exception->getStoreId());

            return $exception;
        }

        self::fail('A declaration was built.');
    }

    /**
     * The patterns of a category's trackers, in order
     *
     * @return list<string>
     */
    private function patterns(DeclarationDataInterface $declaration, string $code): array
    {
        foreach ($declaration->getCategories() as $category) {
            if ($category->getCode() === $code) {
                return array_map(
                    static fn (DeclarationTrackerInterface $tracker): string => $tracker->getPattern(),
                    $category->getTrackers()
                );
            }
        }

        self::fail('The category ' . $code . ' is not declared.');
    }

    private function build(?StorefrontStoresFake $stores = null): DeclarationDataInterface
    {
        return (new DeclarationBuilder(
            $stores ?? new StorefrontStoresFake([1, self::STORE]),
            $this->categories,
            $this->rows,
            new TrackerPatternFactoryFake(),
            $this->translator,
            new DeclarationTrackerFactoryFake(),
            new DeclarationCategoryFactoryFake(),
            new DeclarationDataFactoryFake(),
            new StoreProviderFake([1 => 'Southwind', self::STORE => 'Northwind'])
        ))->build(self::STORE);
    }
}
