<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Factory;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRowFactoryInterface;

/**
 * Delegates to the generated factory of the editor row contract
 */
class TrackerEditorRowFactoryAdapter implements TrackerEditorRowFactoryInterface
{
    /**
     * @param TrackerEditorRowInterfaceFactory $generated
     */
    public function __construct(private readonly TrackerEditorRowInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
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
    ): TrackerEditorRowInterface {
        return $this->generated->create([
            'id' => $id,
            'pattern' => $pattern,
            'storageKind' => $storageKind,
            'categoryCode' => $categoryCode,
            'provider' => $provider,
            'providerUrl' => $providerUrl,
            'required' => $required,
            'origin' => $origin,
            'confidence' => $confidence,
            'reviewed' => $reviewed,
            'source' => $source,
            'createdAt' => $createdAt,
            'purposePhrase' => $purposePhrase,
            'retentionPhrase' => $retentionPhrase,
            'ownText' => $ownText,
            'followsLifetime' => $followsLifetime,
            'defaultText' => $defaultText,
            'storeText' => $storeText,
            'change' => $change,
        ]);
    }
}
