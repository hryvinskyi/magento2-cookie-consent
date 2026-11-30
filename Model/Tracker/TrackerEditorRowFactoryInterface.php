<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;

/**
 * Creates one tracker as the declaration editor lists it
 */
interface TrackerEditorRowFactoryInterface
{
    /**
     * One listed tracker
     *
     * @param int $id
     * @param string $pattern
     * @param StorageKind $storageKind
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param bool $required
     * @param string $origin
     * @param float|null $confidence
     * @param bool $reviewed
     * @param string $source
     * @param \DateTimeImmutable $createdAt
     * @param string $purposePhrase
     * @param string $retentionPhrase
     * @param bool $ownText whether the store view shows the purpose in its own language
     * @param bool $followsLifetime whether how long it is kept follows the consent lifetime setting
     * @param TrackerTextInterface|null $defaultText
     * @param TrackerTextInterface|null $storeText
     * @param TrackerChangeKind|null $change
     * @return TrackerEditorRowInterface
     * @throws \InvalidArgumentException a removal
     */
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
    ): TrackerEditorRowInterface;
}
