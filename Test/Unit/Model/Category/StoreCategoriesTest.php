<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreCategories;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * Each field reads the store's text, then the default text, then the phrase translated for the store
 */
class StoreCategoriesTest extends TestCase
{
    private const STORE = 2;

    /**
     * @var PhraseTranslatorFake
     */
    private PhraseTranslatorFake $translator;

    protected function setUp(): void
    {
        $this->translator = new PhraseTranslatorFake();
    }

    public function testTheStoreTextWinsOverTheDefaultTextAndThePhrase(): void
    {
        $category = CategoryFake::shipped('statistics')
            ->setText(0, 'Default name', 'Default description')
            ->setText(self::STORE, 'Store name', 'Store description');

        $read = $this->read([$category])[0];

        self::assertSame('Store name', $read->getName());
        self::assertSame('Store description', $read->getDescription());
        self::assertSame([], $this->translator->calls, 'Nothing fell through to a phrase.');
    }

    public function testAStoreTextWithOnlyANameTakesTheDescriptionFromTheDefaultText(): void
    {
        $category = CategoryFake::shipped('statistics')
            ->setText(0, 'Default name', 'Default description')
            ->setText(self::STORE, 'Store name', '');

        $read = $this->read([$category])[0];

        self::assertSame('Store name', $read->getName());
        self::assertSame('Default description', $read->getDescription());
    }

    public function testAnEmptyFieldFallsThroughToThePhraseTranslatedForTheStore(): void
    {
        $category = CategoryFake::shipped('statistics')->setText(0, '', 'Default description');

        $read = $this->read([$category])[0];

        self::assertSame(self::STORE . ':Statistics', $read->getName());
        self::assertSame('Default description', $read->getDescription());
        self::assertSame([[self::STORE, ['Statistics']]], $this->translator->calls);
    }

    public function testATextOfAnotherStoreIsNotRead(): void
    {
        $category = CategoryFake::shipped('statistics')->setText(1, 'Other store', 'Other description');

        $read = $this->read([$category])[0];

        self::assertSame(self::STORE . ':Statistics', $read->getName());
        self::assertSame(self::STORE . ':Statistics description', $read->getDescription());
    }

    public function testOnlyThePhrasesThatFellThroughAreTranslatedInOneCall(): void
    {
        $categories = [
            CategoryFake::shipped('necessary', true, 10),
            CategoryFake::shipped('preferences', false, 20)->setText(0, 'Typed preferences', 'Typed description'),
            CategoryFake::shipped('statistics', false, 30)->setText(self::STORE, 'Typed statistics', ''),
        ];

        $this->read($categories);

        self::assertSame(
            [[self::STORE, ['Necessary', 'Necessary description', 'Statistics description']]],
            $this->translator->calls
        );
    }

    public function testThePhraseIsAskedForOnceWhenTwoCategoriesShareIt(): void
    {
        $first = new CategoryFake('first', false, true, 0, 'Shared', 'First description');
        $second = new CategoryFake('second', false, true, 0, 'Shared', 'Second description');

        $read = $this->read([$first, $second]);

        self::assertSame(
            [[self::STORE, ['Shared', 'First description', 'Second description']]],
            $this->translator->calls
        );
        self::assertSame(self::STORE . ':Shared', $read[1]->getName());
    }

    public function testTheTranslatorIsNotCalledWhenNothingFellThrough(): void
    {
        $own = (new CategoryFake('own'))->setText(0, 'Own', 'Own description');

        $read = $this->read([$own])[0];

        self::assertSame('Own', $read->getName());
        self::assertSame([], $this->translator->calls);
    }

    public function testInactiveCategoriesAreAbsent(): void
    {
        $read = $this->read([
            CategoryFake::shipped('necessary', true, 10),
            CategoryFake::shipped('marketing', false, 40)->setActive(false),
        ]);

        self::assertSame(['necessary'], $this->codes($read));
        self::assertSame([[self::STORE, ['Necessary', 'Necessary description']]], $this->translator->calls);
    }

    public function testTheCategoriesAreOrderedBySortOrderThenCode(): void
    {
        $read = $this->read([
            CategoryFake::shipped('marketing', false, 40),
            CategoryFake::shipped('statistics', false, 30),
            CategoryFake::shipped('analytics', false, 30),
            CategoryFake::shipped('necessary', true, 10),
        ]);

        self::assertSame(['necessary', 'analytics', 'statistics', 'marketing'], $this->codes($read));
        self::assertTrue($read[0]->isEssential());
        self::assertFalse($read[1]->isEssential());
    }

    /**
     * @param list<CategoryInterface> $categories
     * @return list<PolicyCategoryInterface>
     */
    private function read(array $categories): array
    {
        return (new StoreCategories(
            new CategoryRepositoryFake($categories),
            $this->translator,
            new PolicyCategoryFactoryFake()
        ))->forStore(self::STORE);
    }

    /**
     * @param list<PolicyCategoryInterface> $categories
     * @return list<string>
     */
    private function codes(array $categories): array
    {
        return array_map(static fn (PolicyCategoryInterface $category): string => $category->getCode(), $categories);
    }
}
