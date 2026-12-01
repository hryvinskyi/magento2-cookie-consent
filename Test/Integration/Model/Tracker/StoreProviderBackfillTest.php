<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Suggestion;
use Hryvinskyi\CookieConsent\Model\Tracker\StoreProviderBackfill;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The trackers and catalogue suggestions the built-in catalogues named after the platform or the module, without a
 * privacy page, are the store's after the backfill on the real tables; any other provider is kept
 */
#[DbIsolation(true)]
class StoreProviderBackfillTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testTheFormerBuiltInProvidersBecomeTheStoreAndEveryOtherProviderIsKept(): void
    {
        $platform = $this->tracker('_cc_bf_platform', 'Magento');
        $module = $this->tracker('_cc_bf_module', 'Cookie Consent');
        $linked = $this->tracker('_cc_bf_linked', 'Magento', 'https://shop.example/privacy');
        $other = $this->tracker('_cc_bf_other', 'Counter');
        $suggested = $this->suggestion('_cc_bf_suggested', 'Magento', null);
        $suggestedOther = $this->suggestion('_cc_bf_suggested_other', 'Counter', null);
        $suggestedLinked = $this->suggestion('_cc_bf_suggested_linked', 'Magento', 'https://shop.example/privacy');
        $advised = $this->suggestion('_cc_bf_advised', 'Magento', null, 'model_advisor');

        $this->backfill()->fill();

        $repository = $this->repository();
        self::assertSame(TrackerInterface::PROVIDER_STORE, $repository->getById($platform)->getProvider());
        self::assertSame(TrackerInterface::PROVIDER_STORE, $repository->getById($module)->getProvider());
        self::assertSame('Magento', $repository->getById($linked)->getProvider(), 'A privacy page was set on purpose.');
        self::assertSame('Counter', $repository->getById($other)->getProvider());
        self::assertSame(TrackerInterface::PROVIDER_STORE, $this->suggestedProvider($suggested));
        self::assertSame('Counter', $this->suggestedProvider($suggestedOther));
        self::assertSame('Magento', $this->suggestedProvider($suggestedLinked));
        self::assertSame('Magento', $this->suggestedProvider($advised), 'Only the catalogue named it so.');
        self::assertSame(0, $this->backfill()->fill(), 'Running it again changes nothing.');
    }

    /**
     * A tracker of the provider, saved through the repository; its id
     *
     * @param string $pattern
     * @param string $provider
     * @param string $url
     * @return int
     */
    private function tracker(string $pattern, string $provider, string $url = ''): int
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);
        $id = $this->repository()->save(
            $factory->manual($pattern, StorageKind::Cookie, 'statistics', $provider, $url)
        )->getId();
        self::assertNotNull($id);

        return $id;
    }

    /**
     * An observation with an advisor's suggestion of the provider; the observation's id
     *
     * @param string $name
     * @param string $provider
     * @param string|null $url
     * @param string $advisor
     * @return int
     */
    private function suggestion(string $name, string $provider, ?string $url, string $advisor = 'catalog'): int
    {
        $observations = $this->objectManager->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $observations);
        $id = $observations->insert(StorageKind::Cookie, $name);
        $this->connection()->insert($this->table(), [
            Suggestion::OBSERVATION_ID => $id,
            Suggestion::ADVISOR => $advisor,
            Suggestion::ATTEMPTS => 1,
            Suggestion::HAS_SUGGESTION => 1,
            Suggestion::CATEGORY_CODE => 'necessary',
            Suggestion::PATTERN => $name,
            Suggestion::PROVIDER => $provider,
            Suggestion::PROVIDER_URL => $url,
        ]);

        return $id;
    }

    /**
     * The provider of the observation's suggestion as stored
     *
     * @param int $observationId
     * @return mixed
     */
    private function suggestedProvider(int $observationId): mixed
    {
        $connection = $this->connection();

        return $connection->fetchOne(
            $connection->select()
                ->from($this->table(), [Suggestion::PROVIDER])
                ->where(Suggestion::OBSERVATION_ID . ' = ?', $observationId)
        );
    }

    private function table(): string
    {
        return $this->resource()->getTableName(Suggestion::TABLE);
    }

    private function connection(): \Magento\Framework\DB\Adapter\AdapterInterface
    {
        return $this->resource()->getConnection();
    }

    private function resource(): ResourceConnection
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);

        return $resource;
    }

    private function backfill(): StoreProviderBackfill
    {
        $backfill = $this->objectManager->get(StoreProviderBackfill::class);
        self::assertInstanceOf(StoreProviderBackfill::class, $backfill);

        return $backfill;
    }

    private function repository(): TrackerRepositoryInterface
    {
        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);

        return $repository;
    }
}
