<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackersResultInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;

/**
 * The declared entries, and the skipped ones each with the reason the tracker rules gave
 */
class KnownTrackersResult implements KnownTrackersResultInterface
{
    /**
     * Both lists are in the order the entries were given.
     *
     * @param list<KnownTrackerInterface> $declared
     * @param list<array{entry:KnownTrackerInterface,reason:TrackerRuleReason}> $skipped
     */
    public function __construct(
        private readonly array $declared = [],
        private readonly array $skipped = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getDeclared(): array
    {
        return $this->declared;
    }

    /**
     * @inheritDoc
     */
    public function getSkipped(): array
    {
        return array_map(
            static fn (array $skip): KnownTrackerInterface => $skip['entry'],
            $this->skipped
        );
    }

    /**
     * @inheritDoc
     */
    public function getReason(KnownTrackerInterface $entry): ?TrackerRuleReason
    {
        foreach ($this->skipped as $skip) {
            if ($skip['entry'] === $entry) {
                return $skip['reason'];
            }
        }

        return null;
    }
}
