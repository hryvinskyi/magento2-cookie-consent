<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake;

use Hryvinskyi\ClientAddress\Model\IpAnonymiser;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Client\UserAgentText;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecord;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecordFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\PagePath;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentStateFactoryFake;

/**
 * Builds the real consent record, as the container's factory would
 */
class ConsentRecordFactoryFake implements ConsentRecordFactoryInterface
{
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
        return new ConsentRecord(
            new ConsentStateFactoryFake(),
            new ConsentIdGrammar(),
            new SnapshotHash(),
            new IpAnonymiser(),
            new UserAgentText(),
            new PagePath(),
            $consentId,
            $storeId,
            $policyHash,
            $revision,
            $method,
            $grantedCodes,
            $decidedAt,
            $recordedAt,
            $userAgent,
            $replacesId,
            $ip,
            $test,
            $page,
            $source
        );
    }
}
