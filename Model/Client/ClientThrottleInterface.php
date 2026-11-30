<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Client;

/**
 * The per-minute allowance of an anonymous endpoint: one for each caller and one for the store as a whole
 */
interface ClientThrottleInterface
{
    /**
     * Count one request for the caller, then for the store, and say whether both are within their limits
     *
     * A caller that is over its own limit is not counted against the store. A limit of 0 means no limit.
     *
     * @param string $clientBucket what the callers of the endpoint are counted in
     * @param string $storeBucket what the stores are counted in
     * @param ClientFingerprint $fingerprint the caller, as the request's fingerprint tells it
     * @param int $storeId
     * @param int $clientLimit requests a minute for each caller
     * @param int $storeLimit requests a minute for the store
     * @return bool false when either allowance is used up
     */
    public function admit(
        string $clientBucket,
        string $storeBucket,
        ClientFingerprint $fingerprint,
        int $storeId,
        int $clientLimit,
        int $storeLimit
    ): bool;
}
