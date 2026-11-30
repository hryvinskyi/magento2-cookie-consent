<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

use Hryvinskyi\CookieConsent\Api\Data\ConsentStatusInterface;
use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;

/**
 * The status of the banner and the setup, refused when it contradicts itself
 *
 * A live banner is set up and asks on at least one store view; a banner that is off asks on none and has no
 * switch-on moment. The revision is at least 1.
 */
class ConsentStatus implements ConsentStatusInterface
{
    /**
     * @param bool $live
     * @param int $liveStoreViews
     * @param bool $setUp
     * @param int $revision
     * @param list<StatusFactInterface> $facts
     * @param int|null $switchedOnAt
     * @param int|null $setupFinishedAt
     * @param int|null $revisionSince
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly bool $live,
        private readonly int $liveStoreViews,
        private readonly bool $setUp,
        private readonly int $revision,
        private readonly array $facts,
        private readonly ?int $switchedOnAt = null,
        private readonly ?int $setupFinishedAt = null,
        private readonly ?int $revisionSince = null
    ) {
        if ($live !== ($liveStoreViews > 0) || (!$live && $switchedOnAt !== null)) {
            throw new \InvalidArgumentException(
                'A live banner asks on some store view and one that is off on none, with no switch-on moment.'
            );
        }
        if ($live && !$setUp) {
            throw new \InvalidArgumentException('A live banner counts as set up.');
        }
        if ($revision < 1) {
            throw new \InvalidArgumentException('A policy revision is at least 1.');
        }
    }

    /**
     * @inheritDoc
     */
    public function isLive(): bool
    {
        return $this->live;
    }

    /**
     * @inheritDoc
     */
    public function getLiveStoreViews(): int
    {
        return $this->liveStoreViews;
    }

    /**
     * @inheritDoc
     */
    public function getSwitchedOnAt(): ?int
    {
        return $this->switchedOnAt;
    }

    /**
     * @inheritDoc
     */
    public function isSetUp(): bool
    {
        return $this->setUp;
    }

    /**
     * @inheritDoc
     */
    public function getSetupFinishedAt(): ?int
    {
        return $this->setupFinishedAt;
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
    public function getRevisionSince(): ?int
    {
        return $this->revisionSince;
    }

    /**
     * @inheritDoc
     */
    public function getFacts(): array
    {
        return $this->facts;
    }
}
