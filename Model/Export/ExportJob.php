<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;

/**
 * One export of consent records as it stands, refused at construction unless its numbers make sense
 *
 * The id is 1 or more, the counts 0 or more, the times 0 or more. The written count may pass a capped total: the
 * file holds every matching record, the total stops at the cap.
 */
class ExportJob implements RecordExportInterface
{
    /**
     * @param int $exportId
     * @param RecordExportStatus $status
     * @param int $total
     * @param bool $totalCapped
     * @param int $done
     * @param bool $includeTest
     * @param string $fileName
     * @param int $createdAt
     * @param int|null $readyAt
     * @param int|null $expiresAt
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly int $exportId,
        private readonly RecordExportStatus $status,
        private readonly int $total,
        private readonly bool $totalCapped,
        private readonly int $done,
        private readonly bool $includeTest,
        private readonly string $fileName,
        private readonly int $createdAt,
        private readonly ?int $readyAt = null,
        private readonly ?int $expiresAt = null
    ) {
        if ($exportId < 1) {
            throw new \InvalidArgumentException('An export id is 1 or more.');
        }
        if ($total < 0 || $done < 0) {
            throw new \InvalidArgumentException('An export counts its records with 0 or more.');
        }
        if ($createdAt < 0 || ($readyAt !== null && $readyAt < 0) || ($expiresAt !== null && $expiresAt < 0)) {
            throw new \InvalidArgumentException('An export keeps its times in unix seconds of 0 or more.');
        }
        if ($fileName === '') {
            throw new \InvalidArgumentException('An export file is offered under a name.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getExportId(): int
    {
        return $this->exportId;
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): RecordExportStatus
    {
        return $this->status;
    }

    /**
     * @inheritDoc
     */
    public function getTotal(): int
    {
        return $this->total;
    }

    /**
     * @inheritDoc
     */
    public function isTotalCapped(): bool
    {
        return $this->totalCapped;
    }

    /**
     * @inheritDoc
     */
    public function getDone(): int
    {
        return $this->done;
    }

    /**
     * @inheritDoc
     */
    public function includesTest(): bool
    {
        return $this->includeTest;
    }

    /**
     * @inheritDoc
     */
    public function getFileName(): string
    {
        return $this->fileName;
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): int
    {
        return $this->createdAt;
    }

    /**
     * @inheritDoc
     */
    public function getReadyAt(): ?int
    {
        return $this->readyAt;
    }

    /**
     * @inheritDoc
     */
    public function getExpiresAt(): ?int
    {
        return $this->expiresAt;
    }
}
