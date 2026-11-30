<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNamesInterface;

/**
 * The reporter's known names, of which the suggestions only ever ask to forget everything; counts how often
 */
class KnownNamesFake implements KnownNamesInterface
{
    /**
     * @var int
     */
    public int $forgotten = 0;

    public function get(StorageKind $kind, string $name): ?array
    {
        return null;
    }

    public function put(
        StorageKind $kind,
        string $name,
        string $day,
        Evidence $evidence,
        ObservationStatus $status
    ): void {
    }

    public function remove(StorageKind $kind, string $name): void
    {
    }

    public function store(): void
    {
    }

    public function forget(): void
    {
        ++$this->forgotten;
    }
}
