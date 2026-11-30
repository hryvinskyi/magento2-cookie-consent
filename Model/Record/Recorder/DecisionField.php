<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder;

/**
 * A field of the decision body, by its JSON key: what a refusal names instead of the value it refused
 */
enum DecisionField: string
{
    case ConsentId = 'consentId';
    case ReplacesId = 'replacesId';
    case Method = 'method';
    case Codes = 'codes';
    case Revision = 'revision';
    case DecidedAt = 'decidedAt';
    case PolicyHash = 'policyHash';
}
