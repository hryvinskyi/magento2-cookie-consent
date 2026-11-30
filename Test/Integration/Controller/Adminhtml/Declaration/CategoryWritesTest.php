<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Declaration;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryBatchSaveInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Declaration's category writes through the real admin, as the island sends them
 *
 * Adding a category, offering one or not, and deleting an offered one each ask every visitor again: the revision
 * goes up once. A new order, new texts and the delete of a category no one is offered change the revision not at
 * all. A delete is refused while a tracker or a blocking rule names the category, with how many of each. A write
 * without the form key is refused before it runs. The parent class adds the access tests for the Declaration's
 * resource, on the add endpoint.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class CategoryWritesTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const ADD = 'backend/cookieconsent/category/add';
    private const TEXTS = 'backend/cookieconsent/category/texts';
    private const OFFERED = 'backend/cookieconsent/category/offered';
    private const REORDER = 'backend/cookieconsent/category/reorder';
    private const DELETE = 'backend/cookieconsent/category/delete';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::declaration';

    /**
     * @var string
     */
    protected $uri = self::ADD;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Send requests the way the browser does, the parent's access tests included
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['store' => 0, 'name' => 'Access', 'description' => '']);
    }

    public function testAddingACategoryRaisesTheRevisionOnceAndAnswersItsCode(): void
    {
        $seen = $this->revision()->current();

        $answer = $this->post(self::ADD, ['store' => 0, 'name' => 'Partner offers', 'description' => 'Offers.']);

        self::assertNull($answer['refused']);
        self::assertSame('partner_offers', $answer['code']);
        $history = $this->history()->above($seen);
        self::assertCount(1, $history);
        self::assertSame('category_added', $history[0]['cause'] ?? null);
        self::assertSame($history[0]['revision'], $this->at($answer, 'revision', 'current'));
        $codes = array_column((array) $answer['categories'], 'code');
        self::assertSame('partner_offers', end($codes), 'a new category goes last');

        $again = $this->post(self::ADD, ['store' => 0, 'name' => 'Partner offers', 'description' => 'More offers.']);
        self::assertSame('partner_offers_2', $again['code'], 'a taken code gets a suffix');
    }

    public function testOfferingACategoryOrNotRaisesTheRevisionOnceEach(): void
    {
        $this->offer(['marketing']);
        $seen = $this->revision()->current();

        $off = $this->post(self::OFFERED, ['store' => 0, 'code' => 'marketing', 'offered' => false]);
        $again = $this->post(self::OFFERED, ['store' => 0, 'code' => 'marketing', 'offered' => false]);

        self::assertNull($off['refused']);
        self::assertSame($off['revision'], $again['revision'], 'the same choice again changes nothing');
        self::assertCount(1, $this->history()->above($seen));
        self::assertFalse($this->categories()->getByCode('marketing')->isActive());

        $this->post(self::OFFERED, ['store' => 0, 'code' => 'marketing', 'offered' => true]);
        self::assertCount(2, $this->history()->above($seen));
    }

    public function testTheEssentialCategoryIsAlwaysOffered(): void
    {
        $seen = $this->revision()->current();

        $answer = $this->post(self::OFFERED, ['store' => 0, 'code' => 'necessary', 'offered' => false]);

        self::assertSame('essential_inactive', $this->at($answer, 'refused', 'reason'));
        self::assertSame([], $this->history()->above($seen));
    }

    public function testANewOrderIsStoredWithoutRaisingTheRevision(): void
    {
        $codes = array_map(
            static fn ($category): string => $category->getCode(),
            $this->categories()->getList()
        );
        $moved = array_merge([$codes[0]], array_reverse(array_slice($codes, 1)));
        $seen = $this->revision()->current();

        $answer = $this->post(self::REORDER, ['store' => 0, 'codes' => $moved]);

        self::assertNull($answer['refused']);
        self::assertSame($moved, array_column((array) $answer['categories'], 'code'));
        self::assertSame([], $this->history()->above($seen));

        $refused = $this->post(self::REORDER, ['store' => 0, 'codes' => array_reverse($moved)]);
        self::assertSame('order_essential_first', $this->at($refused, 'refused', 'reason'));
    }

    public function testTextsAreStoredPerScopeWithoutRaisingTheRevision(): void
    {
        $seen = $this->revision()->current();
        $store = $this->storeViewId();

        $this->post(self::TEXTS, ['store' => 0, 'code' => 'preferences', 'name' => 'Choices', 'description' => '']);
        $answer = $this->post(
            self::TEXTS,
            ['store' => $store, 'code' => 'preferences', 'name' => 'Vorlieben', 'description' => '']
        );

        self::assertNull($answer['refused']);
        $category = $this->categories()->getByCode('preferences');
        self::assertSame('Choices', $category->getText(0)?->getName());
        self::assertSame('Vorlieben', $category->getText($store)?->getName());
        $row = $this->rowOf($answer, 'preferences');
        self::assertSame(['name' => 'Vorlieben', 'description' => ''], $row['storeText']);
        self::assertSame('Choices', $this->at($row, 'fallback', 'name'));
        self::assertSame([], $this->history()->above($seen));

        $refused = $this->post(self::TEXTS, ['store' => 0, 'code' => 'preferences', 'name' => '', 'description' => '']);
        self::assertSame('name_required', $this->at($refused, 'refused', 'reason'));
    }

    public function testDeletingAnOfferedCategoryRaisesTheRevisionOnce(): void
    {
        $code = $this->post(self::ADD, ['store' => 0, 'name' => 'Short lived', 'description' => 'Gone soon.'])['code'];
        self::assertIsString($code);
        $seen = $this->revision()->current();

        $answer = $this->post(self::DELETE, ['store' => 0, 'code' => $code]);

        self::assertNull($answer['refused']);
        self::assertNotContains($code, array_column((array) $answer['categories'], 'code'));
        $history = $this->history()->above($seen);
        self::assertCount(1, $history);
        self::assertSame('category_removed', $history[0]['cause'] ?? null);
        self::assertSame(
            ['error' => 'body'],
            $this->post(self::DELETE, ['store' => 0], 400)
        );
        self::assertSame(
            'unknown_category',
            $this->at($this->post(self::DELETE, ['store' => 0, 'code' => $code]), 'refused', 'reason')
        );
    }

    public function testDeleteIsRefusedWhileATrackerAndARuleNameTheCategory(): void
    {
        $code = $this->post(self::ADD, ['store' => 0, 'name' => 'Held up', 'description' => 'Still in use.'])['code'];
        self::assertIsString($code);
        $trackers = $this->objectOf(TrackerRepositoryInterface::class);
        $trackers->save(
            $this->objectOf(TrackerFactoryInterface::class)->manual('_declaration_held', StorageKind::Cookie, $code)
        );
        $this->objectOf(BlockingRuleRepositoryInterface::class)->save(
            $this->objectOf(BlockingRuleFactoryInterface::class)
                ->create(RuleTarget::ScriptSrc, 'held.example', $code, 'Held')
        );
        $seen = $this->revision()->current();

        $answer = $this->post(self::DELETE, ['store' => 0, 'code' => $code]);

        self::assertSame(['reason' => 'in_use', 'trackers' => 1, 'rules' => 1], $answer['refused']);
        self::assertSame($code, $this->categories()->getByCode($code)->getCode());
        self::assertSame([], $this->history()->above($seen));
    }

    public function testTheEssentialCategoryIsNeverDeleted(): void
    {
        $answer = $this->post(self::DELETE, ['store' => 0, 'code' => 'necessary']);

        self::assertSame('essential_deleted', $this->at($answer, 'refused', 'reason'));
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>}>
     */
    public static function writes(): array
    {
        return [
            'add' => [self::ADD, ['store' => 0, 'name' => 'Refused', 'description' => '']],
            'texts' => [self::TEXTS, ['store' => 0, 'code' => 'preferences', 'name' => 'X', 'description' => '']],
            'offered' => [self::OFFERED, ['store' => 0, 'code' => 'marketing', 'offered' => false]],
            'reorder' => [self::REORDER, ['store' => 0, 'codes' => []]],
            'delete' => [self::DELETE, ['store' => 0, 'code' => 'marketing']],
        ];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('writes')]
    public function testAWriteWithoutTheFormKeyIsRefusedBeforeItRuns(string $path, array $body): void
    {
        $before = $this->snapshot();

        $this->assertPostWithoutFormKeyIsRefused($path, $body);

        self::assertSame($before, $this->snapshot());
    }

    /**
     * What a write could change of the stored categories: each one's order, whether it is offered and its texts
     *
     * @return array<string, array{0: int, 1: bool, 2: string}>
     */
    private function snapshot(): array
    {
        $snapshot = [];
        foreach ($this->categories()->getList() as $category) {
            $snapshot[$category->getCode()] = [
                $category->getSortOrder(),
                $category->isActive(),
                (string) $category->getText(0)?->getName(),
            ];
        }

        return $snapshot;
    }

    /**
     * Make sure the categories are offered before a test changes them
     *
     * @param list<string> $codes
     * @return void
     */
    private function offer(array $codes): void
    {
        $categories = [];
        foreach ($codes as $code) {
            $categories[] = $this->categories()->getByCode($code)->setActive(true);
        }
        $this->objectOf(CategoryBatchSaveInterface::class)->saveAll($categories);
    }

    /**
     * One category's row of an answer
     *
     * @param array<mixed> $answer
     * @param string $code
     * @return array<mixed>
     */
    private function rowOf(array $answer, string $code): array
    {
        foreach ((array) ($answer['categories'] ?? []) as $row) {
            if (is_array($row) && ($row['code'] ?? null) === $code) {
                return $row;
            }
        }
        self::fail(sprintf('The answer lists no "%s".', $code));
    }

    private function categories(): CategoryRepositoryInterface
    {
        return $this->objectOf(CategoryRepositoryInterface::class);
    }

    private function revision(): PolicyRevisionInterface
    {
        return $this->objectOf(PolicyRevisionInterface::class);
    }

    private function history(): RevisionHistoryRows
    {
        return $this->objectOf(RevisionHistoryRows::class);
    }

    /**
     * An object of the container, of the type asked for
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function objectOf(string $type): object
    {
        $object = $this->testObjectManager()->get($type);
        self::assertInstanceOf($type, $object);

        return $object;
    }
}
