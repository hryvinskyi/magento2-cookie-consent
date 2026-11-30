<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One record with everything a person reading it needs: what it allowed, under which revision, when the visitor is
 * asked again, when the record is deleted, what the visitor was shown and the history of its consent id
 *
 * Facts only, never sentences: the page words them in the admin's language and time zone. Times are unix seconds.
 *
 * @api
 */
interface RecordDetailInterface
{
    /**
     * The record itself; a test-mode record says so
     *
     * @return ConsentRecordInterface
     */
    public function getRecord(): ConsentRecordInterface;

    /**
     * Whether the snapshot the record names still reads back as a policy
     *
     * Without it the categories are empty and the time the visitor is asked again is not known.
     *
     * @return bool
     */
    public function hasSnapshot(): bool;

    /**
     * The categories of the record's snapshot in display order, each allowed or not by this record
     *
     * @return list<RecordCategoryStateInterface>
     */
    public function getCategories(): array;

    /**
     * When the record's policy revision was raised; null when the revision history holds no row for it
     *
     * @return int|null
     */
    public function getRevisionRaisedAt(): ?int;

    /**
     * When the visitor is asked again, as a kind
     *
     * @return AskAgain
     */
    public function getAskAgain(): AskAgain;

    /**
     * The time the visitor is asked again; set only when the kind is `At`
     *
     * @return int|null
     */
    public function getAskAgainAt(): ?int;

    /**
     * When the retention purge deletes the record: the time it was recorded plus the retention days
     *
     * @return int
     */
    public function getDeletedAt(): int;

    /**
     * What the visitor was shown
     *
     * @return ShownBannerInterface
     */
    public function getShown(): ShownBannerInterface;

    /**
     * The history of the record's consent id, oldest first, this record included
     *
     * @return list<ConsentRecordInterface>
     */
    public function getHistory(): array;
}
