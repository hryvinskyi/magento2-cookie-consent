<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoryEditRefusedException;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoryEdits;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\CategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\StoredCategoriesFake;
use PHPUnit\Framework\TestCase;

/**
 * The categories item's body becomes categories: an existing one read from the repository and changed, a new one
 * created with its default text; a text whose name and description are both empty removes that store view's text; a
 * text that names a website, a body of another shape and a category that is not stored are refused
 */
class CategoryEditsTest extends TestCase
{
    use ConsentWizardScenario;

    /**
     * An existing category is the stored one changed; a new one is created with the default text sent and its other
     * texts; the categories come in the order sent
     *
     * @return void
     */
    public function testExistingAreChangedAndNewAreCreated(): void
    {
        $categories = $this->edits()->categories([
            'categories' => [
                ['code' => 'marketing', 'active' => false, 'sortOrder' => 35, 'texts' => [
                    ['store' => 2, 'name' => 'Werbung', 'description' => 'Zeigt passende Angebote.'],
                ]],
                ['code' => 'partners', 'active' => true, 'sortOrder' => 50, 'new' => true, 'texts' => [
                    ['store' => 0, 'name' => 'Partners', 'description' => 'Tells partner shops you came.'],
                    ['store' => 1, 'name' => 'Partner shops', 'description' => ''],
                ]],
            ],
        ]);

        self::assertSame(['marketing', 'partners'], array_map(
            static fn (CategoryInterface $category): string => $category->getCode(),
            $categories
        ));
        self::assertSame(4, $categories[0]->getId());
        self::assertFalse($categories[0]->isActive());
        self::assertSame(35, $categories[0]->getSortOrder());
        self::assertSame('Advertising', $categories[0]->getText(0)?->getName());
        self::assertSame('Werbung', $categories[0]->getText(2)?->getName());

        self::assertNull($categories[1]->getId());
        self::assertTrue($categories[1]->isActive());
        self::assertSame(50, $categories[1]->getSortOrder());
        self::assertSame('Tells partner shops you came.', $categories[1]->getText(0)?->getDescription());
        self::assertSame('Partner shops', $categories[1]->getText(1)?->getName());
    }

    /**
     * A text whose name and description are both empty, blanks included, removes that store view's typed text
     *
     * @return void
     */
    public function testEmptiedTextRemovesIt(): void
    {
        $categories = $this->edits()->categories([
            'categories' => [['code' => 'loyalty', 'active' => false, 'sortOrder' => 40, 'texts' => [
                ['store' => 2, 'name' => ' ', 'description' => ''],
            ]]],
        ]);

        self::assertNull($categories[0]->getText(2));
        self::assertSame('Loyalty', $categories[0]->getText(0)?->getName());
    }

    /**
     * A new category whose code an earlier request of the same body created is that category, changed; a code taken
     * by another category is created anew, for the save to refuse
     *
     * @return void
     */
    public function testNewCategorySentAgainIsTheOneCreated(): void
    {
        $partners = new CategoryFake('partners', false, true, 50, '', '', 9);
        $partners->setText(0, 'Partners', 'Tells partner shops you came.');
        $edits = new CategoryEdits(new StoredCategoriesFake([$partners]), new CategoryFactoryFake());
        $entry = ['code' => 'partners', 'active' => true, 'sortOrder' => 50, 'new' => true, 'texts' => [
            ['store' => 0, 'name' => 'Partners', 'description' => 'Tells partner shops you came.'],
        ]];

        self::assertSame(9, $edits->categories(['categories' => [$entry]])[0]->getId());

        $entry['texts'][0]['name'] = 'Partner shops';
        self::assertNull($edits->categories(['categories' => [$entry]])[0]->getId());
        $entry['code'] = 'marketing';
        self::assertNull($this->edits()->categories(['categories' => [$entry]])[0]->getId());
    }

    /**
     * A text that names a website rather than a store view is refused as `text_scope`
     *
     * @return void
     */
    public function testWebsiteScopeIsRefused(): void
    {
        $body = $this->contract('items', 'categories', 'invalid', 'body');
        self::assertIsArray($body);

        self::assertSame('text_scope', $this->refusal($body));
        self::assertSame('text_scope', $this->refusal(['categories' => [
            ['code' => 'loyalty', 'active' => true, 'sortOrder' => 40, 'texts' => [
                ['store' => -1, 'name' => 'Treue', 'description' => ''],
            ]],
        ]]));
    }

    /**
     * A body of another shape is refused as `body`
     *
     * @return void
     */
    public function testBodyOfAnotherShapeIsRefused(): void
    {
        self::assertSame('body', $this->refusal([]));
        self::assertSame('body', $this->refusal(['categories' => ['loyalty' => []]]));
        self::assertSame('body', $this->refusal(['categories' => [['code' => 'loyalty', 'active' => 1]]]));
        self::assertSame('body', $this->refusal(['categories' => [
            ['code' => 'loyalty', 'active' => true, 'sortOrder' => 40, 'texts' => [['store' => 2, 'name' => 3]]],
        ]]));
        self::assertSame('body', $this->refusal(['categories' => [
            ['code' => 'loyalty', 'active' => true, 'sortOrder' => 40, 'new' => 'yes'],
        ]]));
    }

    /**
     * A category not marked new that is not stored is refused, naming it
     *
     * @return void
     */
    public function testUnknownCategoryIsRefused(): void
    {
        try {
            $this->edits()->categories(['categories' => [['code' => 'gone', 'active' => true, 'sortOrder' => 1]]]);
            self::fail('A category that is not stored was edited.');
        } catch (CategoryEditRefusedException $refusal) {
            self::assertSame('gone', $refusal->getCategoryCode());
            self::assertSame('unknown_category', $refusal->getReason());
        }
    }

    /**
     * The edits over the scenario's stored categories
     *
     * @return CategoryEdits
     */
    private function edits(): CategoryEdits
    {
        return new CategoryEdits($this->storedCategories(), new CategoryFactoryFake());
    }

    /**
     * The reason the edits refuse a body with
     *
     * @param array<mixed> $body
     * @return string
     */
    private function refusal(array $body): string
    {
        try {
            $this->edits()->categories($body);
        } catch (InvalidWizardRequestException $refusal) {
            return $refusal->getReason();
        }
        self::fail('The body was not refused.');
    }
}
