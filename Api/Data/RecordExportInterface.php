<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One export of consent records to a CSV file, as it stands
 *
 * The total is counted once, when the export starts, exactly up to the record search's cap; past it the total holds
 * the cap and says so, and the file still holds every matching record. Times are unix seconds.
 *
 * @api
 */
interface RecordExportInterface
{
    /**
     * The export's id
     *
     * @return int
     */
    public function getExportId(): int;

    /**
     * Where the export stands
     *
     * @return RecordExportStatus
     */
    public function getStatus(): RecordExportStatus;

    /**
     * How many records matched the filters when the export started, at most the count's cap
     *
     * @return int
     */
    public function getTotal(): int;

    /**
     * Whether more records matched than the total says: the count stopped at its cap
     *
     * @return bool
     */
    public function isTotalCapped(): bool;

    /**
     * How many records the file holds so far
     *
     * @return int
     */
    public function getDone(): int;

    /**
     * Whether the export takes test-mode records too, and the file has a column that marks them
     *
     * @return bool
     */
    public function includesTest(): bool;

    /**
     * The name the file is offered under: `consent-records-<the UTC date the export started>.csv`
     *
     * @return string
     */
    public function getFileName(): string;

    /**
     * When the export was asked for
     *
     * @return int
     */
    public function getCreatedAt(): int;

    /**
     * When the file was complete; null until it is
     *
     * @return int|null
     */
    public function getReadyAt(): ?int;

    /**
     * When the file stops being offered and is deleted; null until it is complete
     *
     * @return int|null
     */
    public function getExpiresAt(): ?int;
}
