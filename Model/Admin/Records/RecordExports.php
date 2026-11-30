<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;
use Hryvinskyi\CookieConsent\Api\RecordExportInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The Records page's export strip: start an export of what the filters match, follow it, cancel it
 *
 * Every answer is `{"export": the export as it stands}`. The admin whose export it is comes from the caller, read
 * from the backend session; an export of another admin, or one that does not exist, is refused with `unknown_export`
 * as if it did not exist. An admin who already has an active export gets that one back from a start.
 *
 * @phpstan-import-type ExportState from RecordExportPresenter
 */
class RecordExports
{
    private const UNKNOWN = RecordsRequest::UNKNOWN_EXPORT;
    private const UNKNOWN_MESSAGE = 'The signed-in admin has no export under the id asked about.';

    /**
     * @param RecordExportInterface $exports
     * @param RecordExportPresenter $presenter
     */
    public function __construct(
        private readonly RecordExportInterface $exports,
        private readonly RecordExportPresenter $presenter
    ) {
    }

    /**
     * Start exporting what the filters match, or answer the admin's export that is still active
     *
     * @param RecordQueryInterface $filters
     * @param int $adminUserId
     * @return array{export: ExportState}
     */
    public function start(RecordQueryInterface $filters, int $adminUserId): array
    {
        return ['export' => $this->presenter->export($this->exports->start($filters, $adminUserId))];
    }

    /**
     * The admin's export as it stands
     *
     * @param int $exportId
     * @param int $adminUserId
     * @return array{export: ExportState}
     * @throws InvalidWizardRequestException
     */
    public function status(int $exportId, int $adminUserId): array
    {
        try {
            return ['export' => $this->presenter->export($this->exports->get($exportId, $adminUserId))];
        } catch (NoSuchEntityException) {
            throw new InvalidWizardRequestException(self::UNKNOWN, self::UNKNOWN_MESSAGE);
        }
    }

    /**
     * Cancel the admin's export while it is active, and answer it as it stands then
     *
     * @param int $exportId
     * @param int $adminUserId
     * @return array{export: ExportState}
     * @throws InvalidWizardRequestException
     */
    public function cancel(int $exportId, int $adminUserId): array
    {
        try {
            $this->exports->cancel($exportId, $adminUserId);

            return ['export' => $this->presenter->export($this->exports->get($exportId, $adminUserId))];
        } catch (NoSuchEntityException) {
            throw new InvalidWizardRequestException(self::UNKNOWN, self::UNKNOWN_MESSAGE);
        }
    }
}
