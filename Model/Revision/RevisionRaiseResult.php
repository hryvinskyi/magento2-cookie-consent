<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Revision;

use Hryvinskyi\CookieConsent\Api\Data\RevisionRaiseResultInterface;

/**
 * The answer of a raise from a seen revision; refuses a revision below 1
 */
class RevisionRaiseResult implements RevisionRaiseResultInterface
{
    /**
     * @param int $revision
     * @param bool $raised
     * @throws \InvalidArgumentException the revision is below 1
     */
    public function __construct(
        private readonly int $revision,
        private readonly bool $raised
    ) {
        if ($revision < PolicyRevision::FIRST) {
            throw new \InvalidArgumentException('A policy revision is at least 1.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function isRaised(): bool
    {
        return $this->raised;
    }
}
