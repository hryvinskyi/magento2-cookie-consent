<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;

/**
 * Creates consent records
 */
interface ConsentRecordFactoryInterface
{
    /**
     * A consent record
     *
     * @param string $consentId a lower-case UUID v4
     * @param int $storeId
     * @param string $policyHash 64 lower-case hexadecimal characters
     * @param int $revision 1 to 999 999 999
     * @param DecisionMethod $method
     * @param list<string> $grantedCodes one to 32 distinct category codes
     * @param int $decidedAt ten digits of unix seconds, as the browser said
     * @param int $recordedAt unix seconds, by the server's clock
     * @param string $userAgent cleaned and cut, as a client fingerprint holds it
     * @param string|null $replacesId a lower-case UUID v4
     * @param string|null $ip an anonymised address, as a client fingerprint holds it
     * @param bool $test whether the decision was made in test mode
     * @param string $page the path of the page the decision was made on, or empty
     * @param DecisionSource $source where on the storefront it was made
     * @return ConsentRecordInterface
     * @throws InvalidDecisionException
     * @throws InvalidRecordException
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
    ): ConsentRecordInterface;
}
