<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Exception;

/**
 * The policy snapshot of a store cannot be built
 *
 * A section that failed, content that cannot be written as canonical JSON, or a document that does not read back
 * as a policy. Nothing is stored for the store; the cause, when there is one, is the previous exception, and the
 * message is for the log.
 *
 * @api
 */
class SnapshotUnavailableException extends \RuntimeException
{
    /**
     * @param int $storeId
     * @param string $detail what failed, for the log
     * @param \Throwable|null $previous
     */
    public function __construct(
        private readonly int $storeId,
        string $detail,
        ?\Throwable $previous = null
    ) {
        parent::__construct(
            'The consent policy snapshot of store ' . $storeId . ' cannot be built: ' . $detail,
            0,
            $previous
        );
    }

    /**
     * The store whose snapshot could not be built
     *
     * @return int
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }
}
