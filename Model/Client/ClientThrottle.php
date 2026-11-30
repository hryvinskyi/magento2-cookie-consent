<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Client;

use Hryvinskyi\RateLimit\Api\RateLimiterInterface;

/**
 * Counts a request in windows of one minute, for its caller and then for its store
 *
 * Each endpoint names its own buckets, so a flood of one kind of request cannot use up the room another kind needs.
 */
class ClientThrottle implements ClientThrottleInterface
{
    public const WINDOW_SECONDS = 60;

    /**
     * @param RateLimiterInterface $rateLimiter
     */
    public function __construct(private readonly RateLimiterInterface $rateLimiter)
    {
    }

    /**
     * @inheritDoc
     */
    public function admit(
        string $clientBucket,
        string $storeBucket,
        ClientFingerprint $fingerprint,
        int $storeId,
        int $clientLimit,
        int $storeLimit
    ): bool {
        return $this->rateLimiter->hit(
            $clientBucket,
            $fingerprint->getThrottleSubject(),
            $clientLimit,
            self::WINDOW_SECONDS
        ) && $this->rateLimiter->hit($storeBucket, (string) $storeId, $storeLimit, self::WINDOW_SECONDS);
    }
}
