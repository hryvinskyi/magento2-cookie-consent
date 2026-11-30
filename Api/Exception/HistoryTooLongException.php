<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * The history of a consent id holds more records than one erasure may delete; nothing was deleted
 *
 * Carries the bound and no consent id: the message is for the log, and the delivery layer words the refusal.
 *
 * @api
 */
class HistoryTooLongException extends \RuntimeException
{
    /**
     * @param int $bound the most records one erasure deletes
     */
    public function __construct(private readonly int $bound)
    {
        parent::__construct(
            'The history of the consent id holds more than ' . $bound . ' records; nothing was deleted.'
        );
    }

    /**
     * The most records one erasure deletes
     *
     * @return int
     */
    public function getBound(): int
    {
        return $this->bound;
    }
}
