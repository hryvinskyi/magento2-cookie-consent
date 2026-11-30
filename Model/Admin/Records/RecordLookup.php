<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Records;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\ConsentHistoryErasureInterface;
use Hryvinskyi\CookieConsent\Api\ConsentRecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Exception\HistoryTooLongException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * One record as the Records page's drawer opens it, found by its consent id
 *
 * The answer is `{"detail": the record's detail}`; for an admin who may delete histories it also carries
 * `"erase": {"count": n, "tooLong": bool}` — how many records deleting this id's history would delete now, the
 * number the drawer's confirmation states, or that the history is longer than one deletion may take (then `count`
 * is 0 and the drawer offers no deletion). Without that permission the answer has no `erase` member. An id that names
 * no record is refused with `not_found`; the id is never written into the refusal.
 *
 * @phpstan-import-type RecordDetail from RecordDetailPresenter
 * @phpstan-type EraseFacts array{count: int, tooLong: bool}
 * @phpstan-type DetailAnswer array{detail: RecordDetail, erase?: EraseFacts}
 */
class RecordLookup
{
    public const NOT_FOUND = 'not_found';

    /**
     * @param ConsentRecordDetailInterface $details
     * @param ConsentHistoryErasureInterface $erasure
     * @param RecordDetailPresenter $presenter
     * @param RecordsPermissions $permissions
     */
    public function __construct(
        private readonly ConsentRecordDetailInterface $details,
        private readonly ConsentHistoryErasureInterface $erasure,
        private readonly RecordDetailPresenter $presenter,
        private readonly RecordsPermissions $permissions
    ) {
    }

    /**
     * The record stored under a consent id, as the drawer opens it
     *
     * @param string $consentId a lower-case UUID v4
     * @return DetailAnswer
     * @throws InvalidWizardRequestException when no record has the id
     */
    public function open(string $consentId): array
    {
        try {
            $detail = $this->details->describe($consentId);
        } catch (NoSuchEntityException) {
            throw new InvalidWizardRequestException(self::NOT_FOUND, 'No record has the consent id asked about.');
        }
        $answer = ['detail' => $this->presenter->detail($detail)];
        if ($this->permissions->mayDelete()) {
            $answer['erase'] = $this->eraseFacts($consentId);
        }

        return $answer;
    }

    /**
     * How many records deleting the id's history would delete now
     *
     * @param string $consentId
     * @return EraseFacts
     */
    private function eraseFacts(string $consentId): array
    {
        try {
            return ['count' => $this->erasure->count($consentId), 'tooLong' => false];
        } catch (HistoryTooLongException) {
            return ['count' => 0, 'tooLong' => true];
        }
    }
}
