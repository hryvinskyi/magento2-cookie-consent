<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;

/**
 * The real policy revision, except that every raise writes its row and is then refused as exhausted
 *
 * It stands for a raise that fails after it wrote, so a test sees whether the caller's transaction takes that
 * row back with the write.
 */
class RefusingPolicyRevision implements PolicyRevisionInterface
{
    /**
     * @param PolicyRevisionInterface $revision the revision the container builds
     */
    public function __construct(private readonly PolicyRevisionInterface $revision)
    {
    }

    /**
     * @inheritDoc
     */
    public function current(): int
    {
        return $this->revision->current();
    }

    /**
     * @inheritDoc
     */
    public function raise(RevisionCause $cause, string $detail = ''): int
    {
        $this->revision->raise($cause, $detail);

        throw new InvalidRevisionException(InvalidRevisionReason::Exhausted);
    }
}
