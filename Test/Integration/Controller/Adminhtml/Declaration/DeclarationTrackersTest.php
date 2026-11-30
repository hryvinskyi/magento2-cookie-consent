<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Declaration's trackers read through the real admin: the default texts with what each tracker falls back to, a
 * store view's own text and what the default texts show for it to translate from, the changes since the revision and
 * the lifetime of a choice, and the refusal of a store view without a storefront
 *
 * The parent class adds the access tests for the Declaration's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class DeclarationTrackersTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const TRACKERS = 'backend/cookieconsent/declaration/trackers';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::declaration';

    /**
     * @var string
     */
    protected $uri = self::TRACKERS;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testListsTheDefaultTextsAndAStoreViewsOwnTexts(): void
    {
        $id = $this->declare('_a2b_probe', 'Counts probes.', '1 year', 'Zählt Proben.', '1 Jahr');

        $default = $this->byId($this->read(self::TRACKERS, ['store' => '']));
        self::assertSame('_a2b_probe', $default[$id]['pattern']);
        self::assertSame('cookie', $default[$id]['kind']);
        self::assertSame('hand', $default[$id]['source']);
        self::assertSame(['purpose' => 'Counts probes.', 'retention' => '1 year'], $default[$id]['defaultText']);
        self::assertNull($default[$id]['storeText']);
        self::assertTrue($default[$id]['ownText']);
        self::assertFalse($default[$id]['needsText']);
        self::assertSame('added', $default[$id]['change']);

        $store = $this->byId($this->read(self::TRACKERS, ['store' => (string) $this->storeViewId()]));
        self::assertSame(['purpose' => 'Zählt Proben.', 'retention' => '1 Jahr'], $store[$id]['storeText']);
        self::assertSame(['purpose' => 'Counts probes.', 'retention' => '1 year'], $store[$id]['fallback']);
    }

    public function testAStoreViewIsGivenWhatTheDefaultTextsShowToTranslateFromEvenForATrackerWordedByAPhrase(): void
    {
        $this->declare('_a2b_typed', 'Counts typed probes.', '1 year', '', '');

        $default = $this->byId($this->read(self::TRACKERS, ['store' => '']));
        $store = $this->byId($this->read(self::TRACKERS, ['store' => (string) $this->storeViewId()]));

        $phrased = 0;
        foreach ($default as $id => $row) {
            $pattern = is_string($row['pattern'] ?? null) ? $row['pattern'] : '';
            self::assertSame($row['fallback'], $store[$id]['reference'] ?? null, $pattern);
            self::assertSame($row['fallback'], $row['reference'], $pattern);
            $phrased += $row['defaultText'] === null && is_array($row['fallback'])
                && ($row['fallback']['purpose'] ?? '') !== '' ? 1 : 0;
        }
        self::assertGreaterThan(0, $phrased, 'The built-in trackers are worded by their source phrases alone.');
    }

    public function testAnswersWhatChangedSinceTheRevisionAndTheLifetimeOfAChoice(): void
    {
        $this->declare('_a2b_first', 'Counts.', '', '', '');

        $answer = $this->read(self::TRACKERS, ['store' => '0']);

        self::assertIsInt($this->at($answer, 'changes', 'revision'));
        self::assertGreaterThanOrEqual(1, $this->at($answer, 'changes', 'added'));
        self::assertIsInt($this->at($answer, 'changes', 'edited'));
        self::assertIsInt($this->at($answer, 'changes', 'removed'));
        self::assertIsString($this->at($answer, 'changes', 'since'));
        self::assertGreaterThan(0, $this->at($answer, 'lifetimeDays'));
    }

    public function testListsTheShopsOwnConsentCookieAsBuiltInAndFollowingTheLifetime(): void
    {
        $rows = (array) $this->at($this->read(self::TRACKERS, ['store' => '']), 'trackers');

        $builtIn = array_values(array_filter(
            $rows,
            static fn ($row): bool => is_array($row) && $row['followsLifetime'] === true
        ));
        self::assertCount(1, $builtIn);
        self::assertTrue($builtIn[0]['required']);
        self::assertSame('necessary', $builtIn[0]['category']);
    }

    public function testRefusesAStoreViewWithoutAStorefront(): void
    {
        self::assertSame(['error' => 'unknown_store'], $this->read(self::TRACKERS, ['store' => '9999'], 400));
    }

    /**
     * Declare a tracker a person typed with its default text and, for the store view, its own
     */
    private function declare(
        string $pattern,
        string $purpose,
        string $retention,
        string $storePurpose,
        string $storeRetention
    ): int {
        $factory = $this->testObjectManager()->get(TrackerFactoryInterface::class);
        $repository = $this->testObjectManager()->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);
        $tracker = $factory->manual($pattern, StorageKind::Cookie, 'statistics', 'Probe', '', $purpose, $retention);
        if ($storePurpose !== '' || $storeRetention !== '') {
            $tracker->setText($this->storeViewId(), $storePurpose, $storeRetention);
        }

        return (int) $repository->save($tracker)->getId();
    }

    /**
     * The trackers of an answer by id
     *
     * @param array<mixed> $answer
     * @return array<int, array<string, mixed>>
     */
    private function byId(array $answer): array
    {
        $rows = [];
        foreach ((array) $this->at($answer, 'trackers') as $row) {
            self::assertIsArray($row);
            self::assertIsInt($row['id'] ?? null);
            $fields = [];
            foreach ($row as $name => $value) {
                $fields[(string) $name] = $value;
            }
            $rows[$row['id']] = $fields;
        }

        return $rows;
    }
}
