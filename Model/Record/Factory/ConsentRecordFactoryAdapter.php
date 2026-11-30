<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordFactoryInterface;

/**
 * Delegates to the generated factory of the consent record contract
 *
 * A replaced consent and an address that are absent are left out of the arguments rather than passed as null, so
 * the record's own defaults apply whichever object manager builds it.
 */
class ConsentRecordFactoryAdapter implements ConsentRecordFactoryInterface
{
    /**
     * @param ConsentRecordInterfaceFactory $generated
     */
    public function __construct(private readonly ConsentRecordInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $consentId,
        int $storeId,
        string $policyHash,
        int $revision,
        DecisionMethod $method,
        array $grantedCodes,
        int $decidedAt,
        int $recordedAt,
        string $userAgent = '',
        ?string $replacesId = null,
        ?string $ip = null,
        bool $test = false,
        string $page = '',
        DecisionSource $source = DecisionSource::Unknown
    ): ConsentRecordInterface {
        $data = [
            'consentId' => $consentId,
            'storeId' => $storeId,
            'policyHash' => $policyHash,
            'revision' => $revision,
            'method' => $method,
            'grantedCodes' => $grantedCodes,
            'decidedAt' => $decidedAt,
            'recordedAt' => $recordedAt,
            'userAgent' => $userAgent,
            'test' => $test,
            'page' => $page,
            'source' => $source,
        ];
        if ($replacesId !== null) {
            $data['replacesId'] = $replacesId;
        }
        if ($ip !== null) {
            $data['ip'] = $ip;
        }

        return $this->generated->create($data);
    }
}
