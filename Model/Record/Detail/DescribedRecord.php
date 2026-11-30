<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Detail;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterface;

/**
 * A record with the facts its detail adds, as the detail service gathered them
 *
 * The times a record may lack come last and default to null, so a detail without them is created by leaving their
 * keys out.
 */
class DescribedRecord implements RecordDetailInterface
{
    /**
     * @param ConsentRecordInterface $record
     * @param bool $snapshot
     * @param list<RecordCategoryStateInterface> $categories
     * @param AskAgain $askAgain
     * @param int $deletedAt
     * @param ShownBannerInterface $shown
     * @param list<ConsentRecordInterface> $history
     * @param int|null $revisionRaisedAt
     * @param int|null $askAgainAt
     */
    public function __construct(
        private readonly ConsentRecordInterface $record,
        private readonly bool $snapshot,
        private readonly array $categories,
        private readonly AskAgain $askAgain,
        private readonly int $deletedAt,
        private readonly ShownBannerInterface $shown,
        private readonly array $history,
        private readonly ?int $revisionRaisedAt = null,
        private readonly ?int $askAgainAt = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getRecord(): ConsentRecordInterface
    {
        return $this->record;
    }

    /**
     * @inheritDoc
     */
    public function hasSnapshot(): bool
    {
        return $this->snapshot;
    }

    /**
     * @inheritDoc
     */
    public function getCategories(): array
    {
        return $this->categories;
    }

    /**
     * @inheritDoc
     */
    public function getRevisionRaisedAt(): ?int
    {
        return $this->revisionRaisedAt;
    }

    /**
     * @inheritDoc
     */
    public function getAskAgain(): AskAgain
    {
        return $this->askAgain;
    }

    /**
     * @inheritDoc
     */
    public function getAskAgainAt(): ?int
    {
        return $this->askAgainAt;
    }

    /**
     * @inheritDoc
     */
    public function getDeletedAt(): int
    {
        return $this->deletedAt;
    }

    /**
     * @inheritDoc
     */
    public function getShown(): ShownBannerInterface
    {
        return $this->shown;
    }

    /**
     * @inheritDoc
     */
    public function getHistory(): array
    {
        return $this->history;
    }
}
