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
use Hryvinskyi\CookieConsent\Api\Exception\HistoryTooLongException;

/**
 * Deletes the whole history of a consent id from the Records page, never one record of it
 *
 * The answer is `{"deleted": n}`, how many records went; 0 for a history deleted already, so a repeated request is
 * harmless. A history longer than one deletion may take is refused with `history_too_long` and nothing is deleted;
 * the drawer words that. Nothing is logged here, and the id is never written into a refusal.
 */
class HistoryDeletion
{
    public const TOO_LONG = 'history_too_long';

    /**
     * @param ConsentHistoryErasureInterface $erasure
     */
    public function __construct(private readonly ConsentHistoryErasureInterface $erasure)
    {
    }

    /**
     * Delete every record of the id's history
     *
     * @param string $consentId a lower-case UUID v4
     * @return array{deleted: int}
     * @throws InvalidWizardRequestException when the history is too long to delete here
     */
    public function delete(string $consentId): array
    {
        try {
            return ['deleted' => $this->erasure->erase($consentId)];
        } catch (HistoryTooLongException $tooLong) {
            throw new InvalidWizardRequestException(self::TOO_LONG, $tooLong->getMessage(), $tooLong);
        }
    }
}
