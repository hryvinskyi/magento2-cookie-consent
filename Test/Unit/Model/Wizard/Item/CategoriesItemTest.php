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
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoriesItem;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\CategoryShownTexts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\DictionaryTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\ScopeLocalesFake;
use PHPUnit\Framework\TestCase;

/**
 * The categories item: its slice (every stored category with its tracker count, its typed texts and what visitors
 * read without one at every scope) and its save, one batch that raises the revision once when the offered set changes
 * and nothing when the same body comes again; a refused category answers the slice as stored, with the category named
 */
class CategoriesItemTest extends TestCase
{
    use ConsentWizardScenario;

    /**
     * The item is `categories` under the setup's access rule, and its slice is the fixture's; each store view's
     * wording is read in one pass for every phrase
     *
     * @return void
     */
    public function testItemAndSliceAreTheContracts(): void
    {
        $item = new CategoriesItem($this->categoriesSlice());

        self::assertMatchesRegularExpression(DraftItemProviderInterface::ID_PATTERN, $item->getId());
        self::assertSame('categories', $item->getId());
        self::assertSame('Hryvinskyi_CookieConsent::setup', $item->getAclResource());
        $this->assertContract($item->getEndpoints(), 'items', 'categories', 'endpoints');
        $this->assertContract($item->state(), 'items', 'categories', 'state');
        self::assertSame([1, 2], array_column($this->translator()->calls, 0));
        self::assertCount(4, $this->translator()->calls[0][1]);
    }

    /**
     * The default scope is worded as the first store view of the default scope's locale translates it; a store whose
     * environment cannot be entered shows the phrases as written, and the failure is logged
     *
     * @return void
     */
    public function testDefaultScopeFollowsItsLocalesStoreAndAFailingStoreShowsThePhrases(): void
    {
        $shown = new CategoryShownTexts(
            new DictionaryTranslatorFake([2 => ['Necessary' => 'Notwendig']], [1]),
            new StorefrontStoresFake([1, 2]),
            new ScopeLocalesFake(['default' => 'de_DE', 'store:1' => 'en_GB', 'store:2' => 'de_DE']),
            $this->logger()
        );

        $necessary = $shown->forCategories($this->storedCategories()->getList())['necessary'];

        self::assertSame(['default', 'store:1', 'store:2'], array_keys($necessary));
        self::assertSame('Notwendig', $necessary['default']['name']);
        self::assertSame('Necessary', $necessary['store:1']['name']);
        self::assertCount(1, $this->logger()->records);
        self::assertSame(1, $this->logger()->records[0]['context']['store'] ?? null);
    }

    /**
     * Two changes of the offered set, a store view's text, an emptied text and a new category are stored in one batch
     * that raises the revision once; the same body again changes nothing and raises nothing
     *
     * @return void
     */
    public function testSaveStoresOneBatchAndRepeatingItChangesNothing(): void
    {
        $body = $this->contract('items', 'categories', 'save', 'body');
        self::assertIsArray($body);

        $this->assertContract($this->categoriesSave()->save($body), 'items', 'categories', 'save', 'answer');
        $this->assertContract($this->categoriesSave()->save($body), 'items', 'categories', 'save', 'answer');

        self::assertCount(2, $this->batchSave()->batches);
        self::assertSame(5, $this->revision()->current());
    }

    /**
     * A category the rules refuse refuses the batch: the answer is the slice as stored with the category and the
     * rule's reason; a category not stored and not marked new is refused before the batch
     *
     * @return void
     */
    public function testRefusedCategoryAnswersTheStoredSliceAndNamesIt(): void
    {
        $body = $this->contract('items', 'categories', 'refused', 'body');
        self::assertIsArray($body);
        $this->batchSave()->refusal = new CategoryBatchException('partners', CategoryRuleReason::NameRequired);

        $this->assertContract($this->categoriesSave()->save($body), 'items', 'categories', 'refused', 'answer');

        $this->batchSave()->refusal = null;
        $unknown = $this->categoriesSave()->save([
            'categories' => [['code' => 'gone', 'active' => true, 'sortOrder' => 60]],
        ]);
        self::assertSame([['code' => 'gone', 'reason' => 'unknown_category', 'message' => null]], $unknown['refused']);
        self::assertCount(1, $this->batchSave()->batches);
        self::assertSame(4, $this->revision()->current());
    }

    /**
     * A batch that would raise a revision that can go no higher is refused whole as `exhausted`; a text naming a
     * website is refused as `text_scope`; an empty list stores nothing
     *
     * @return void
     */
    public function testWholeRequestRefusals(): void
    {
        $this->batchSave()->refusal = new InvalidRevisionException(InvalidRevisionReason::Exhausted);
        $body = $this->contract('items', 'categories', 'save', 'body');
        self::assertIsArray($body);
        self::assertSame('exhausted', $this->refusal($body));

        $invalid = $this->contract('items', 'categories', 'invalid', 'body');
        self::assertIsArray($invalid);
        self::assertSame('text_scope', $this->refusal($invalid));

        $this->batchSave()->refusal = null;
        $this->batchSave()->batches = [];
        self::assertSame([], $this->categoriesSave()->save(['categories' => []])['refused']);
        self::assertSame([], $this->batchSave()->batches);
    }

    /**
     * The reason the save refuses a body with
     *
     * @param array<mixed> $body
     * @return string
     */
    private function refusal(array $body): string
    {
        try {
            $this->categoriesSave()->save($body);
        } catch (InvalidWizardRequestException $refusal) {
            return $refusal->getReason();
        }
        self::fail('The body was not refused.');
    }
}
