<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRow;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRowFactoryInterface;

/**
 * Builds the real editor row, as the container would
 */
class TrackerEditorRowFactoryFake implements TrackerEditorRowFactoryInterface
{
    public function create(
        int $id,
        string $pattern,
        StorageKind $storageKind,
        string $categoryCode,
        string $provider,
        string $providerUrl,
        bool $required,
        string $origin,
        ?float $confidence,
        bool $reviewed,
        string $source,
        \DateTimeImmutable $createdAt,
        string $purposePhrase,
        string $retentionPhrase,
        bool $ownText,
        bool $followsLifetime,
        ?TrackerTextInterface $defaultText = null,
        ?TrackerTextInterface $storeText = null,
        ?TrackerChangeKind $change = null
    ): TrackerEditorRowInterface {
        return new TrackerEditorRow(
            $id,
            $pattern,
            $storageKind,
            $categoryCode,
            $provider,
            $providerUrl,
            $required,
            $origin,
            $confidence,
            $reviewed,
            $source,
            $createdAt,
            $purposePhrase,
            $retentionPhrase,
            $ownText,
            $followsLifetime,
            $defaultText,
            $storeText,
            $change
        );
    }
}
