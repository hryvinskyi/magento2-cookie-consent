<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordFactoryInterface;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Records for a test, built through the container's record factory, each under a consent id of its own
 */
class Records
{
    /** A policy hash; the record table names no snapshot by key, so no snapshot is needed */
    public const HASH = 'a3f1c2d4e5b6978812ab34cd56ef7890a1b2c3d4e5f60718293a4b5c6d7e8f90';

    public const DECIDED_AT = 1794528000;

    /**
     * A new lower-case UUID v4, so no two tests and no two runs share a consent id
     *
     * @return string
     */
    public static function newId(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }

    /**
     * A record of the default store under a consent id
     *
     * @param string $consentId
     * @param DecisionMethod $method
     * @param list<string> $codes
     * @param int $recordedAt
     * @param string $userAgent
     * @param string|null $ip
     * @return ConsentRecordInterface
     */
    public static function record(
        string $consentId,
        DecisionMethod $method = DecisionMethod::AcceptAll,
        array $codes = ['necessary', 'preferences', 'statistics', 'marketing'],
        int $recordedAt = self::DECIDED_AT + 2,
        string $userAgent = 'Mozilla/5.0 (X11; Linux x86_64)',
        ?string $ip = '203.0.113.0'
    ): ConsentRecordInterface {
        $factory = Bootstrap::getObjectManager()->get(ConsentRecordFactoryInterface::class);
        if (!$factory instanceof ConsentRecordFactoryInterface) {
            throw new \LogicException('The container does not resolve the consent record factory.');
        }

        return $factory->create(
            $consentId,
            1,
            self::HASH,
            1,
            $method,
            $codes,
            self::DECIDED_AT,
            $recordedAt,
            $userAgent,
            null,
            $ip
        );
    }
}
