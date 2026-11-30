<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ExportFileInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface as RecordExportDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Hryvinskyi\CookieConsent\Model\Export\ExportJob;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The exports of one admin: one export, which another admin cannot see; a cancel marks it cancelled
 */
class RecordExportsFake implements RecordExportInterface
{
    /**
     * @var list<array{RecordQueryInterface, int}>
     */
    public array $started = [];

    /**
     * @var list<array{int, int}>
     */
    public array $cancelled = [];

    public function __construct(
        public RecordExportDataInterface $export,
        public int $owner = 5
    ) {
    }

    public function start(RecordQueryInterface $filters, int $adminUserId): RecordExportDataInterface
    {
        $this->started[] = [$filters, $adminUserId];

        return $this->export;
    }

    public function get(int $exportId, int $adminUserId): RecordExportDataInterface
    {
        if ($exportId !== $this->export->getExportId() || $adminUserId !== $this->owner) {
            throw new NoSuchEntityException(__('The admin has no such export.'));
        }

        return $this->export;
    }

    public function latest(int $adminUserId): ?RecordExportDataInterface
    {
        return $adminUserId === $this->owner ? $this->export : null;
    }

    public function cancel(int $exportId, int $adminUserId): void
    {
        $this->get($exportId, $adminUserId);
        $this->cancelled[] = [$exportId, $adminUserId];
        $export = $this->export;
        $this->export = new ExportJob(
            $export->getExportId(),
            RecordExportStatus::Cancelled,
            $export->getTotal(),
            $export->isTotalCapped(),
            $export->getDone(),
            $export->includesTest(),
            $export->getFileName(),
            $export->getCreatedAt()
        );
    }

    public function open(int $exportId, int $adminUserId): ExportFileInterface
    {
        throw new \LogicException('The fake exports open no file.');
    }
}
