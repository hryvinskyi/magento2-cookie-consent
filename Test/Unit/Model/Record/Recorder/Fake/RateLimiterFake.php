<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\RateLimit\Api\RateLimiterInterface;

/**
 * Grants everything except in the buckets told to refuse; records every hit asked for
 */
class RateLimiterFake implements RateLimiterInterface
{
    /**
     * @var list<array{bucket: string, subject: string, limit: int, window: int}>
     */
    public array $hits = [];

    /**
     * @param list<string> $refusing
     */
    public function __construct(public array $refusing = [])
    {
    }

    public function take(string $bucket, string $subject, int $requested, int $limit, int $windowSeconds): int
    {
        return $this->hit($bucket, $subject, $limit, $windowSeconds) ? $requested : 0;
    }

    public function hit(string $bucket, string $subject, int $limit, int $windowSeconds): bool
    {
        $this->hits[] = ['bucket' => $bucket, 'subject' => $subject, 'limit' => $limit, 'window' => $windowSeconds];

        return !in_array($bucket, $this->refusing, true);
    }
}
