<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * A declared tracker as plain data, and the tracker that plain data holds
 *
 * The shape: `{"pattern":"…","kind":"cookie","provider":"…","providerUrl":"…","purpose":"…","retention":"…"}`,
 * every value a string. The declaration's cached document and its snapshot section both spell a tracker so. Data
 * read back is parsed, never cast: anything that is not exactly that shape — a key missing or added, a value of
 * another type, a storage kind that does not exist — reads as nothing.
 */
class TrackerFields
{
    private const KEYS = ['kind', 'pattern', 'provider', 'providerUrl', 'purpose', 'retention'];

    /**
     * @param DeclarationTrackerFactoryInterface $trackers
     */
    public function __construct(private readonly DeclarationTrackerFactoryInterface $trackers)
    {
    }

    /**
     * The fields of a tracker
     *
     * @param DeclarationTrackerInterface $tracker
     * @return array{pattern: string, kind: string, provider: string, providerUrl: string, purpose: string,
     *     retention: string}
     */
    public function write(DeclarationTrackerInterface $tracker): array
    {
        return [
            'pattern' => $tracker->getPattern(),
            'kind' => $tracker->getStorageKind()->value,
            'provider' => $tracker->getProvider(),
            'providerUrl' => $tracker->getProviderUrl(),
            'purpose' => $tracker->getPurpose(),
            'retention' => $tracker->getRetention(),
        ];
    }

    /**
     * The tracker the data holds; null for anything that is not exactly a tracker's fields
     *
     * @param mixed $data
     * @return DeclarationTrackerInterface|null
     */
    public function read(mixed $data): ?DeclarationTrackerInterface
    {
        if (!is_array($data)) {
            return null;
        }
        $keys = array_map('strval', array_keys($data));
        sort($keys);
        if ($keys !== self::KEYS) {
            return null;
        }
        $pattern = $data['pattern'];
        $kind = is_string($data['kind']) ? StorageKind::tryFrom($data['kind']) : null;
        $provider = $data['provider'];
        $providerUrl = $data['providerUrl'];
        $purpose = $data['purpose'];
        $retention = $data['retention'];
        if (!is_string($pattern) || $kind === null || !is_string($provider) || !is_string($providerUrl)
            || !is_string($purpose) || !is_string($retention)
        ) {
            return null;
        }

        return $this->trackers->create($pattern, $kind, $provider, $providerUrl, $purpose, $retention);
    }
}
