<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Declaration's tracker writes through the real admin, as the island sends them
 *
 * A tracker typed in the default texts is stored with its default text and one typed in a store view with that store
 * view's own text; a kind never changes after the first save; a name another tracker of the kind has is refused,
 * as is a built-in tracker's removal; none of it raises the revision. A write without the form key is refused
 * before it runs. The parent class adds the access tests for the Declaration's resource, on the save endpoint.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class TrackerWritesTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const SAVE = 'backend/cookieconsent/tracker/save';
    private const REMOVE = 'backend/cookieconsent/tracker/remove';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::declaration';

    /**
     * @var string
     */
    protected $uri = self::SAVE;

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
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, $this->body(['pattern' => '_a2b_access']));
    }

    public function testATrackerAddedInTheDefaultTextsIsStoredWithItsDefaultTextAndAnswersTheListing(): void
    {
        $seen = $this->revision()->current();

        $answer = $this->post(self::SAVE, $this->body());

        self::assertNull($answer['refused']);
        $id = $this->at($answer, 'id');
        self::assertIsInt($id);
        $stored = $this->trackers()->getById($id);
        self::assertSame('_a2b_new', $stored->getPattern());
        self::assertSame('hand', $stored->getSource());
        self::assertSame('Counts probes.', $stored->getText(0)?->getPurpose());
        self::assertSame('1 year', $stored->getText(0)->getRetention());
        self::assertContains($id, array_column((array) $answer['trackers'], 'id'));
        self::assertSame($seen, $this->revision()->current(), 'A tracker does not ask every visitor again by itself.');
        self::assertGreaterThanOrEqual(1, $this->at($answer, 'changes', 'added'));
    }

    public function testATrackerEditedInAStoreViewWritesThatStoreViewsTextAndLeavesTheDefaultTextAlone(): void
    {
        $id = $this->idOf($this->post(self::SAVE, $this->body()));
        $store = $this->storeViewId();

        $answer = $this->post(self::SAVE, $this->body([
            'id' => $id,
            'store' => $store,
            'purpose' => 'Zählt Proben.',
            'retention' => '1 Jahr',
        ]));

        self::assertNull($answer['refused']);
        $stored = $this->trackers()->getById($id);
        self::assertSame('Counts probes.', $stored->getText(0)?->getPurpose());
        self::assertSame('Zählt Proben.', $stored->getText($store)?->getPurpose());
        self::assertSame('1 Jahr', $stored->getText($store)->getRetention());

        $this->post(self::SAVE, $this->body(['id' => $id, 'store' => $store, 'purpose' => '', 'retention' => '']));
        self::assertNull(
            $this->trackers()->getById($id)->getText($store),
            'Both texts empty: the store view shows the default one.'
        );
    }

    public function testTheKindOfASavedTrackerIsRefusedWhenItChanges(): void
    {
        $id = $this->idOf($this->post(self::SAVE, $this->body()));

        $answer = $this->post(self::SAVE, $this->body(['id' => $id, 'kind' => 'local_storage']));

        self::assertSame(['reason' => 'kind_changed', 'patternReason' => null], $answer['refused']);
        self::assertNull($answer['id']);
        self::assertSame('cookie', $this->trackers()->getById($id)->getStorageKind()->value);
    }

    /**
     * @param array<string, mixed> $change
     */
    #[DataProvider('refusedSaves')]
    public function testASaveTheRulesRefuseIsPartOfTheAnswer(
        array $change,
        string $reason,
        ?string $patternReason
    ): void {
        $this->post(self::SAVE, $this->body());

        $answer = $this->post(self::SAVE, $this->body($change + ['id' => null]));

        self::assertSame(['reason' => $reason, 'patternReason' => $patternReason], $answer['refused']);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string, 2: string|null}>
     */
    public static function refusedSaves(): array
    {
        return [
            'a name another tracker of the kind has' => [[], 'pattern_taken', null],
            'an empty name' => [['pattern' => ''], 'pattern_invalid', 'empty'],
            'a name outside the grammar' => [['pattern' => 'a b'], 'pattern_invalid', 'character'],
            'a category that does not exist' => [
                ['pattern' => '_a2b_other', 'category' => 'nowhere'],
                'category_unknown',
                null,
            ],
            'a privacy page that is not https' => [
                ['pattern' => '_a2b_other', 'providerUrl' => 'http://insecure.example/privacy'],
                'provider_url_invalid',
                null,
            ],
        ];
    }

    public function testTheSameNameInAnotherKindIsAllowed(): void
    {
        $this->post(self::SAVE, $this->body());

        $answer = $this->post(self::SAVE, $this->body(['kind' => 'local_storage']));

        self::assertNull($answer['refused']);
    }

    public function testATrackerIsRemovedAndAnUnknownOneIsRefused(): void
    {
        $id = $this->idOf($this->post(self::SAVE, $this->body()));

        $removed = $this->post(self::REMOVE, ['store' => 0, 'id' => $id]);
        $again = $this->post(self::REMOVE, ['store' => 0, 'id' => $id]);

        self::assertNull($removed['refused']);
        self::assertNotContains($id, array_column((array) $removed['trackers'], 'id'));
        self::assertSame(['reason' => 'unknown_tracker', 'patternReason' => null], $again['refused']);
    }

    public function testTheShopsOwnTrackersCannotBeRemovedOrReworded(): void
    {
        $rows = (array) $this->at($this->post(self::REMOVE, ['store' => 0, 'id' => 999999]), 'trackers');
        $builtIn = array_values(array_filter($rows, static fn ($row): bool => is_array($row) && $row['required']));
        self::assertNotSame([], $builtIn);
        $row = $builtIn[0];

        $removed = $this->post(self::REMOVE, ['store' => 0, 'id' => $row['id']]);
        $moved = $this->post(self::SAVE, $this->body([
            'id' => $row['id'],
            'pattern' => $row['pattern'],
            'kind' => $row['kind'],
            'category' => 'marketing',
            'provider' => $row['provider'],
            'providerUrl' => $row['providerUrl'],
        ]));

        self::assertSame('required_locked', $this->at($removed, 'refused', 'reason'));
        self::assertSame('required_locked', $this->at($moved, 'refused', 'reason'));
    }

    public function testABodyOfTheWrongShapeIsRefused(): void
    {
        self::assertSame(['error' => 'body'], $this->post(self::SAVE, ['store' => 0], 400));
        self::assertSame(['error' => 'unknown_kind'], $this->post(self::SAVE, $this->body(['kind' => 'beacon']), 400));
        self::assertSame(['error' => 'unknown_store'], $this->post(self::SAVE, $this->body(['store' => 9999]), 400));
        self::assertSame(['error' => 'body'], $this->post(self::REMOVE, ['store' => 0, 'id' => 'x'], 400));
    }

    public function testAWriteWithoutTheFormKeyIsRefusedBeforeItRuns(): void
    {
        $this->assertPostWithoutFormKeyIsRefused(self::SAVE, $this->body(['pattern' => '_a2b_forged']));
        $this->assertPostWithoutFormKeyIsRefused(self::REMOVE, ['store' => 0, 'id' => 1]);

        self::assertNull($this->trackers()->find(StorageKind::Cookie, '_a2b_forged'));
    }

    /**
     * A save's body: a new cookie in the statistics category, with its default text, in the default texts
     *
     * @param array<string, mixed> $change
     * @return array<string, mixed>
     */
    private function body(array $change = []): array
    {
        return $change + [
            'store' => 0,
            'id' => null,
            'pattern' => '_a2b_new',
            'kind' => 'cookie',
            'category' => 'statistics',
            'provider' => 'Probe',
            'providerUrl' => '',
            'purpose' => 'Counts probes.',
            'retention' => '1 year',
        ];
    }

    /**
     * The id a save answered
     *
     * @param array<mixed> $answer
     */
    private function idOf(array $answer): int
    {
        $id = $this->at($answer, 'id');
        self::assertIsInt($id, (string) json_encode($answer));

        return $id;
    }

    private function trackers(): TrackerRepositoryInterface
    {
        $repository = $this->testObjectManager()->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);

        return $repository;
    }

    private function revision(): PolicyRevisionInterface
    {
        $revision = $this->testObjectManager()->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $revision;
    }
}
