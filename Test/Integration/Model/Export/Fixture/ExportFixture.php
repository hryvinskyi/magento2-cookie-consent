<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Export\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Hryvinskyi\CookieConsent\Api\RecordQueryFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Export\ExportCleaner;
use Hryvinskyi\CookieConsent\Model\Export\ExportFilesInterface;
use Hryvinskyi\CookieConsent\Model\Export\ExportJobRowsInterface;
use Hryvinskyi\CookieConsent\Model\Export\ExportWorker;
use Hryvinskyi\CookieConsent\Model\Export\RecordExport;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordStoreInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\Records;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * The container's export pieces on one clock, records seeded in a period of their own, and every file a test's
 * exports named, so the test can delete them when it ends
 *
 * The rows go with the test's transaction; the files are on disk, so `removeFiles()` deletes each one any export of
 * the test named, and every export file that appeared while the test ran.
 */
class ExportFixture
{
    /** A period long before any real record, so the records already in the table never match */
    public const FROM = 1400000000;
    public const TO = self::FROM + 1000;

    public const ADMIN = 990001;
    public const OTHER_ADMIN = 990002;

    /**
     * @var list<string> the export files there were before the test
     */
    private array $before;

    /**
     * @param ExportClock $clock
     */
    public function __construct(public readonly ExportClock $clock)
    {
        $this->before = $this->files()->names();
    }

    /**
     * Write a record in the fixture's period and answer its consent id
     *
     * @param int $second seconds into the period
     * @param int $storeId
     * @param string $userAgent
     * @param bool $test
     * @param DecisionMethod $method
     * @return string
     */
    public function record(
        int $second,
        int $storeId = 1,
        string $userAgent = 'Integration agent',
        bool $test = false,
        DecisionMethod $method = DecisionMethod::AcceptAll
    ): string {
        $consentId = Records::newId();
        $record = $this->get(ConsentRecordFactoryInterface::class)->create(
            $consentId,
            $storeId,
            Records::HASH,
            1,
            $method,
            ['necessary'],
            Records::DECIDED_AT,
            self::FROM + $second,
            $userAgent,
            null,
            null,
            $test,
            '/women.html',
            DecisionSource::Banner
        );
        $this->get(ConsentRecordStoreInterface::class)->insertOrFind($record);

        return $consentId;
    }

    /**
     * The export use case on the fixture's clock
     *
     * @return RecordExportInterface
     */
    public function exports(): RecordExportInterface
    {
        return $this->create(RecordExport::class, ['clock' => $this->clock]);
    }

    /**
     * A background run on the fixture's clock
     *
     * @param int $batchSize
     * @return ExportWorker
     */
    public function worker(int $batchSize = 2): ExportWorker
    {
        return $this->create(ExportWorker::class, ['clock' => $this->clock, 'batchSize' => $batchSize]);
    }

    /**
     * The cleaner on the fixture's clock
     *
     * @return ExportCleaner
     */
    public function cleaner(): ExportCleaner
    {
        return $this->create(ExportCleaner::class, ['clock' => $this->clock]);
    }

    /**
     * Filters for the fixture's period
     *
     * @param int|null $storeId
     * @param bool $includeTest
     * @return RecordQueryInterface
     */
    public function filters(?int $storeId = null, bool $includeTest = false): RecordQueryInterface
    {
        return $this->get(RecordQueryFactoryInterface::class)
            ->create(20, $includeTest, self::FROM, self::TO, $storeId);
    }

    /**
     * The export table, as the container wires it
     *
     * @return ExportJobRowsInterface
     */
    public function rows(): ExportJobRowsInterface
    {
        return $this->get(ExportJobRowsInterface::class);
    }

    /**
     * The export files, as the container wires them
     *
     * @return ExportFilesInterface
     */
    public function files(): ExportFilesInterface
    {
        return $this->get(ExportFilesInterface::class);
    }

    /**
     * The content of the file an export names now
     *
     * @param int $exportId
     * @return string
     */
    public function content(int $exportId): string
    {
        $file = $this->rows()->byId($exportId)['file'] ?? null;
        if ($file === null) {
            throw new \LogicException('The export names no file.');
        }
        $content = file_get_contents($this->files()->path($file));
        if ($content === false) {
            throw new \LogicException('The export file cannot be read.');
        }

        return $content;
    }

    /**
     * Delete every export file that appeared while the test ran
     *
     * @return void
     */
    public function removeFiles(): void
    {
        $files = $this->files();
        foreach (array_diff($files->names(), $this->before) as $name) {
            $files->delete($name);
        }
    }

    /**
     * A shared instance of a type, checked
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = $this->objectManager()->get($type);
        if (!$instance instanceof $type) {
            throw new \LogicException(sprintf('The container does not resolve %s.', $type));
        }

        return $instance;
    }

    /**
     * A new instance of a type with some arguments, checked
     *
     * @template T of object
     * @param class-string<T> $type
     * @param array<string, mixed> $arguments
     * @return T
     */
    private function create(string $type, array $arguments): object
    {
        $instance = $this->objectManager()->create($type, $arguments);
        if (!$instance instanceof $type) {
            throw new \LogicException(sprintf('The container does not create %s.', $type));
        }

        return $instance;
    }

    private function objectManager(): ObjectManagerInterface
    {
        return Bootstrap::getObjectManager();
    }
}
