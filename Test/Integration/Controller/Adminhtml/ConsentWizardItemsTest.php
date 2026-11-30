<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Api\CategoryBatchSaveInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCountsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The consent wizard's two draft items saved through their endpoints, the real container and the database, in the
 * order the page sends them: the categories, then the revision
 *
 * A categories save that changes the offered set raises the revision once; the same body again changes nothing; the
 * revision item's save from the revision seen before both then raises nothing more, so one wizard save asks every
 * visitor again once. The parent class adds the access tests of the categories endpoint. Every row a test writes is
 * rolled back with the test's transaction.
 *
 * A plain raise takes the number the history table's identity counter hands out, and that counter only goes up, also
 * across rolled-back test transactions: the number a category save raises to is read from the history, never worked
 * out from the revision seen. A raise from a seen revision claims the very next number, so that one is.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ConsentWizardItemsTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const CATEGORIES = 'backend/cookieconsent/wizard_categories/save';
    private const REVISION = 'backend/cookieconsent/wizard_revision/save';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @var string
     */
    protected $uri = self::CATEGORIES;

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
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['categories' => []]);
    }

    public function testOneWizardSaveRaisesTheRevisionOnce(): void
    {
        $this->offer(['statistics', 'marketing']);
        $seen = $this->revision()->current();
        $storeId = $this->storeViewId();
        $body = ['categories' => [
            $this->entry('statistics', false),
            $this->entry('marketing', false),
            $this->entry('preferences', true, [
                ['store' => $storeId, 'name' => 'Vorlieben', 'description' => 'Merkt sich Ihre Auswahl.'],
            ]),
        ]];

        $first = $this->post(self::CATEGORIES, $body);

        self::assertSame([], $first['refused'] ?? null);
        $history = $this->history()->above($seen);
        self::assertCount(1, $history, 'the categories save raised the revision more than once');
        self::assertSame('categories_changed', $history[0]['cause'] ?? null);
        $raised = $history[0]['revision'];
        self::assertSame($raised, $first['revision'] ?? null);
        $rows = $this->rowsByCode($first);
        self::assertFalse($rows['statistics']['active'] ?? null);
        self::assertFalse($rows['marketing']['active'] ?? null);
        self::assertContains(
            ['store' => $storeId, 'name' => 'Vorlieben', 'description' => 'Merkt sich Ihre Auswahl.'],
            (array) $this->at($rows, 'preferences', 'texts')
        );
        self::assertFalse($this->categories()->getByCode('statistics')->isActive());
        self::assertSame('Vorlieben', $this->categories()->getByCode('preferences')->getText($storeId)?->getName());

        $again = $this->post(self::CATEGORIES, $body);
        self::assertSame($first, $again);
        self::assertSame($history, $this->history()->above($seen));

        $revision = $this->post(self::REVISION, ['seen' => $seen]);
        self::assertSame($raised, $revision['current'] ?? null);
        self::assertFalse($revision['raised'] ?? null);
        self::assertSame($history, $this->history()->above($seen));
        self::assertSame($raised, $this->revision()->current());
    }

    public function testTheRevisionItemAloneSentTwiceRaisesOnce(): void
    {
        $seen = $this->revision()->current();

        $first = $this->post(self::REVISION, ['seen' => $seen]);
        $second = $this->post(self::REVISION, ['seen' => $seen]);

        self::assertSame([$seen + 1, true], [$first['current'] ?? null, $first['raised'] ?? null]);
        self::assertSame([$seen + 1, false], [$second['current'] ?? null, $second['raised'] ?? null]);
        self::assertIsString($first['since'] ?? null);
        self::assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $first['since']);
        $rows = $this->history()->above($seen);
        self::assertCount(1, $rows);
        self::assertSame('manual', $rows[0]['cause'] ?? null);
    }

    public function testRefusals(): void
    {
        $seen = $this->revision()->current();

        self::assertSame(
            ['error' => 'unknown_revision'],
            $this->post(self::REVISION, ['seen' => $seen + 5], 400)
        );
        self::assertSame(
            ['error' => 'text_scope'],
            $this->post(self::CATEGORIES, ['categories' => [
                $this->entry('preferences', true, [
                    ['store' => 'website:1', 'name' => 'Vorlieben', 'description' => ''],
                ]),
            ]], 400)
        );
        $refused = $this->post(self::CATEGORIES, ['categories' => [
            ['code' => 'Bad Code', 'active' => true, 'sortOrder' => 90, 'new' => true, 'texts' => [
                ['store' => 0, 'name' => 'Bad', 'description' => 'A code outside the grammar.'],
            ]],
        ]]);
        self::assertSame([['code' => 'Bad Code', 'reason' => 'code_invalid', 'message' => null]], $refused['refused']);
        self::assertSame($seen, $refused['revision'] ?? null);
        self::assertSame([], $this->history()->above($seen));
    }

    public function testTrackersAreCountedPerCategory(): void
    {
        $counts = $this->objectOf(TrackerCountsInterface::class);
        $before = $counts->countByCategory()['statistics'] ?? 0;
        $trackers = $this->objectOf(TrackerRepositoryInterface::class);
        $factory = $this->objectOf(TrackerFactoryInterface::class);
        $trackers->save($factory->manual('_wizard_count_test', StorageKind::Cookie, 'statistics'));

        self::assertSame($before + 1, $counts->countByCategory()['statistics'] ?? 0);
        $answer = $this->post(self::CATEGORIES, ['categories' => []]);
        self::assertSame($before + 1, $this->rowsByCode($answer)['statistics']['trackers'] ?? null);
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
     * A category's entry in the save body, at its stored position
     *
     * @param string $code
     * @param bool $active
     * @param list<array<string, mixed>> $texts
     * @return array<string, mixed>
     */
    private function entry(string $code, bool $active, array $texts = []): array
    {
        return [
            'code' => $code,
            'active' => $active,
            'sortOrder' => $this->categories()->getByCode($code)->getSortOrder(),
            'new' => false,
            'texts' => $texts,
        ];
    }

    /**
     * The answer's categories, keyed by code
     *
     * @param array<mixed> $answer
     * @return array<string, array<mixed>>
     */
    private function rowsByCode(array $answer): array
    {
        self::assertIsArray($answer['categories'] ?? null);
        $rows = [];
        foreach ($answer['categories'] as $row) {
            self::assertIsArray($row);
            self::assertIsString($row['code'] ?? null);
            $rows[$row['code']] = $row;
        }

        return $rows;
    }

    /**
     * The category repository
     *
     * @return CategoryRepositoryInterface
     */
    private function categories(): CategoryRepositoryInterface
    {
        return $this->objectOf(CategoryRepositoryInterface::class);
    }

    /**
     * The policy revision
     *
     * @return PolicyRevisionInterface
     */
    private function revision(): PolicyRevisionInterface
    {
        return $this->objectOf(PolicyRevisionInterface::class);
    }

    /**
     * The rows of the revision history
     *
     * @return RevisionHistoryRows
     */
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
