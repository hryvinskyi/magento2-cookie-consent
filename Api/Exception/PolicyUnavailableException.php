<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * The policy of a store cannot be built
 *
 * What a caller does with it: a guard steps aside and logs it, and the storefront prints nothing of the module for
 * that request. Nothing is cached for the store, so the next request tries again. The cause, when there is one, is
 * the previous exception; the message is for the log.
 *
 * @api
 */
class PolicyUnavailableException extends \RuntimeException
{
    /**
     * @param PolicyUnavailableReason $reason
     * @param int $storeId
     * @param \Throwable|null $previous
     */
    public function __construct(
        private readonly PolicyUnavailableReason $reason,
        private readonly int $storeId,
        ?\Throwable $previous = null
    ) {
        parent::__construct(
            'The consent policy of store ' . $storeId . ' cannot be built: ' . $reason->value,
            0,
            $previous
        );
    }

    /**
     * Why the policy could not be built
     *
     * @return PolicyUnavailableReason
     */
    public function getReason(): PolicyUnavailableReason
    {
        return $this->reason;
    }

    /**
     * The store whose policy could not be built
     *
     * @return int
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }
}
