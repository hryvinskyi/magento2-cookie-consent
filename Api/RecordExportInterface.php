<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ExportFileInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordExportInterface as RecordExportDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Exports the consent records a search matches to a CSV file, built in the background
 *
 * A person has one active export at a time. A background run writes the file a batch at a time and may take several
 * turns; leaving the page does not stop it. The complete file is offered for a day and then deleted. Every export
 * belongs to the admin user who asked for it: to anyone else it does not exist. The caller says who asks; nothing
 * here reads a session.
 *
 * @api
 */
interface RecordExportInterface
{
    /** For how many seconds a complete file is offered */
    public const LINK_LIFETIME = 86400;

    /**
     * Start an export of the records the filters match, or answer the person's export that is still active
     *
     * The filters' period, store view, method and test-mode choice count; their cursor and page size do not: the
     * file holds every matching record, newest first.
     *
     * @param RecordQueryInterface $filters
     * @param int $adminUserId
     * @return RecordExportDataInterface
     */
    public function start(RecordQueryInterface $filters, int $adminUserId): RecordExportDataInterface;

    /**
     * The person's export under an id
     *
     * @param int $exportId
     * @param int $adminUserId
     * @return RecordExportDataInterface
     * @throws NoSuchEntityException when there is none, or it belongs to someone else
     */
    public function get(int $exportId, int $adminUserId): RecordExportDataInterface;

    /**
     * The person's newest export, unless it was cancelled or its file has expired; null when there is none
     *
     * @param int $adminUserId
     * @return RecordExportDataInterface|null
     */
    public function latest(int $adminUserId): ?RecordExportDataInterface;

    /**
     * Cancel the person's export while it is active and delete its partial file; a final export is left as it is
     *
     * @param int $exportId
     * @param int $adminUserId
     * @return void
     * @throws NoSuchEntityException when there is none, or it belongs to someone else
     */
    public function cancel(int $exportId, int $adminUserId): void;

    /**
     * The person's complete file, while it is offered
     *
     * @param int $exportId
     * @param int $adminUserId
     * @return ExportFileInterface
     * @throws NoSuchEntityException when there is no such export, it belongs to someone else, it is not complete,
     *     or its file has expired or is gone
     */
    public function open(int $exportId, int $adminUserId): ExportFileInterface;
}
