<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\Data\CategoryShareInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBucketInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;
use Hryvinskyi\CookieConsent\Api\Data\StoreChoiceRowInterface;

/**
 * The choices of a period, refused when a part of it is counted on another basis than the whole
 */
class ChoiceOverview implements ChoiceOverviewInterface
{
    /**
     * @param int $days
     * @param string $from
     * @param string $to
     * @param int|null $storeId
     * @param int|null $countingSince
     * @param ChoiceSplitInterface $split
     * @param int $categoryBase
     * @param list<CategoryShareInterface> $categoryShares
     * @param list<ChoiceBucketInterface> $buckets
     * @param list<StoreChoiceRowInterface> $storeRows
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly int $days,
        private readonly string $from,
        private readonly string $to,
        private readonly ?int $storeId,
        private readonly ?int $countingSince,
        private readonly ChoiceSplitInterface $split,
        private readonly int $categoryBase,
        private readonly array $categoryShares,
        private readonly array $buckets,
        private readonly array $storeRows
    ) {
        if ($days < 1 || $categoryBase < 0) {
            throw new \InvalidArgumentException('A period has at least one day and no negative count.');
        }
        foreach ($buckets as $bucket) {
            $this->checkBasis($bucket->getSplit());
        }
        foreach ($storeRows as $row) {
            $this->checkBasis($row->getSplit());
        }
    }

    /**
     * @inheritDoc
     */
    public function getDays(): int
    {
        return $this->days;
    }

    /**
     * @inheritDoc
     */
    public function getFrom(): string
    {
        return $this->from;
    }

    /**
     * @inheritDoc
     */
    public function getTo(): string
    {
        return $this->to;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): ?int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getBasis(): ChoiceBasis
    {
        return $this->split->getBasis();
    }

    /**
     * @inheritDoc
     */
    public function getCountingSince(): ?int
    {
        return $this->countingSince;
    }

    /**
     * @inheritDoc
     */
    public function getSplit(): ChoiceSplitInterface
    {
        return $this->split;
    }

    /**
     * @inheritDoc
     */
    public function hasNumbers(): bool
    {
        return $this->split->hasNumbers();
    }

    /**
     * @inheritDoc
     */
    public function getCategoryBase(): int
    {
        return $this->categoryBase;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryShares(): array
    {
        return $this->categoryShares;
    }

    /**
     * @inheritDoc
     */
    public function getBuckets(): array
    {
        return $this->buckets;
    }

    /**
     * @inheritDoc
     */
    public function getStoreRows(): array
    {
        return $this->storeRows;
    }

    /**
     * Refuse a part counted on another basis than the whole
     *
     * @param ChoiceSplitInterface $part
     * @return void
     * @throws \InvalidArgumentException
     */
    private function checkBasis(ChoiceSplitInterface $part): void
    {
        if ($part->getBasis() !== $this->split->getBasis()) {
            throw new \InvalidArgumentException('Every figure of a period is counted on one basis.');
        }
    }
}
